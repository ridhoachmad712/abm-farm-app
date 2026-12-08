<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\EggGrade;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\EggSale;
use App\Models\EggSaleLine;
use App\Models\EggSalePayment;
use App\Services\EggInventoryService;
use App\Services\EggSalesService;
use App\Support\Decimal;
use App\Support\DocumentNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EggSaleController extends Controller
{
    public function __construct(
        private EggSalesService $sales,
        private EggInventoryService $inventory,
    ) {}

    public function index(Request $request): Response
    {
        $filter = $request->string('filter')->toString();

        $sales = EggSale::with(['customer', 'lines'])
            ->when($filter === 'draft', fn ($q) => $q->where('status', DocumentStatus::Draft))
            ->when($filter === 'piutang', fn ($q) => $q->where('status', DocumentStatus::Posted)->whereColumn('amount_paid', '<', 'total'))
            ->when($filter === 'lunas', fn ($q) => $q->where('status', DocumentStatus::Posted)->whereColumn('amount_paid', '>=', 'total'))
            ->when($filter === 'dibatalkan', fn ($q) => $q->where('status', DocumentStatus::Cancelled))
            ->orderByDesc('sale_date')->orderByDesc('id')
            ->paginate(20)->withQueryString()
            ->through(fn (EggSale $s): array => [
                'id' => $s->id,
                'number' => $s->number,
                'date' => $s->sale_date->toDateString(),
                'customer' => $s->customer?->name ?? 'Pelanggan umum',
                'status' => $s->status->value,
                'status_label' => $s->status->label(),
                'payment_status' => $s->status === DocumentStatus::Posted ? $s->paymentStatus() : null,
                'is_overdue' => $s->isOverdue(),
                'quantity' => (int) $s->lines->sum('quantity'),
                'total' => (float) $s->total,
                'balance' => (float) $s->balance(),
            ]);

        return Inertia::render('Sales/Index', ['sales' => $sales, 'filter' => $filter]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Sales/Form', [
            'sale' => null,
            'defaults' => ['customer_id' => $request->integer('customer_id') ?: null],
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $sale = DB::transaction(function () use ($data, $request): EggSale {
            $sale = EggSale::create([
                ...collect($data)->except('lines')->all(),
                'number' => DocumentNumber::next('PJT', 'egg_sales', Carbon::parse($data['sale_date'])),
                'status' => DocumentStatus::Draft,
                'created_by' => $request->user()->id,
            ]);
            $sale->lines()->createMany($data['lines']);

            return $sale;
        });

        return redirect()->route('penjualan.show', $sale)->with('success', 'Penjualan tersimpan sebagai draft. Posting untuk mengurangi stok.');
    }

    public function show(EggSale $sale): Response
    {
        $sale->load(['customer', 'lines', 'payments.creator']);
        $posted = $sale->status === DocumentStatus::Posted;

        return Inertia::render('Sales/Show', [
            'sale' => [
                'id' => $sale->id,
                'number' => $sale->number,
                'date' => $sale->sale_date->toDateString(),
                'customer' => $sale->customer?->only(['id', 'name', 'phone', 'address']),
                'status' => $sale->status->value,
                'status_label' => $sale->status->label(),
                'lines' => $sale->lines->map(fn (EggSaleLine $l): array => [
                    'id' => $l->id,
                    'grade_label' => $l->grade->label(),
                    'quantity' => $l->quantity,
                    'price_per_tray' => (float) $l->price_per_tray,
                    'line_total' => (float) $l->line_total,
                ]),
                'subtotal' => (float) $sale->subtotal,
                'discount' => (float) $sale->discount,
                'total' => (float) $sale->total,
                'amount_paid' => (float) $sale->amount_paid,
                'balance' => (float) $sale->balance(),
                'payment_status' => $posted ? $sale->paymentStatus() : null,
                'initial_payment' => (float) $sale->initial_payment,
                'initial_payment_method' => $sale->initial_payment_method->label(),
                'due_date' => $sale->due_date?->toDateString(),
                'is_overdue' => $sale->isOverdue(),
                'delivery_status' => $sale->delivery_status,
                'delivered_at' => $sale->delivered_at?->format('d/m/Y H:i'),
                'payments' => $sale->payments->map(fn (EggSalePayment $p): array => [
                    'id' => $p->id,
                    'date' => $p->paid_date->toDateString(),
                    'amount' => (float) $p->amount,
                    'method' => $p->method->label(),
                    'notes' => $p->notes,
                    'by' => $p->creator?->name,
                ]),
                'posted_at' => $sale->posted_at?->format('d/m/Y H:i'),
                'cancel_reason' => $sale->cancel_reason,
                'notes' => $sale->notes,
            ],
            'paymentMethods' => PaymentMethod::options(),
            'permissions' => [
                'edit' => $sale->isDraft() && Gate::allows('kelola-penjualan'),
                'post' => $sale->isDraft() && Gate::allows('kelola-penjualan'),
                'cancel' => $this->canCancel($sale),
                'pay' => $posted && Decimal::isPositive($sale->balance()) && Gate::allows('catat-pembayaran'),
                'deliver' => $posted && $sale->delivery_status !== 'diserahkan' && Gate::allows('kelola-penjualan'),
            ],
        ]);
    }

    public function edit(EggSale $sale): Response
    {
        abort_unless($sale->isDraft(), 403, 'Penjualan yang sudah diposting tidak dapat diubah.');
        $sale->load('lines');

        return Inertia::render('Sales/Form', [
            'sale' => [
                'id' => $sale->id,
                'number' => $sale->number,
                'sale_date' => $sale->sale_date->toDateString(),
                'customer_id' => $sale->customer_id,
                'discount' => (float) $sale->discount,
                'initial_payment' => (float) $sale->initial_payment,
                'initial_payment_method' => $sale->initial_payment_method->value,
                'due_date' => $sale->due_date?->toDateString(),
                'notes' => $sale->notes,
                'lines' => $sale->lines->map(fn (EggSaleLine $l): array => [
                    'grade' => $l->grade->value,
                    'quantity' => $l->quantity,
                    'price_per_tray' => (float) $l->price_per_tray,
                ]),
            ],
            'defaults' => [],
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, EggSale $sale): RedirectResponse
    {
        abort_unless($sale->isDraft(), 403);
        $data = $this->validated($request);

        DB::transaction(function () use ($sale, $data): void {
            $sale->update(collect($data)->except('lines')->all());
            $sale->lines()->delete();
            $sale->lines()->createMany($data['lines']);
        });

        return redirect()->route('penjualan.show', $sale)->with('success', 'Draft penjualan diperbarui.');
    }

    public function post(Request $request, EggSale $sale): RedirectResponse
    {
        return $this->attempt(
            fn () => $this->sales->post($sale, $request->user()),
            'Penjualan diposting. Stok telur dikurangi.',
        );
    }

    public function cancel(Request $request, EggSale $sale): RedirectResponse
    {
        abort_unless($this->canCancel($sale), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->attempt(
            fn () => $this->sales->cancel($sale, $data['reason'], $request->user()),
            'Penjualan dibatalkan.',
        );
    }

    public function pay(Request $request, EggSale $sale): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'paid_date' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [], ['amount' => 'jumlah', 'paid_date' => 'tanggal bayar', 'method' => 'cara bayar']);

        return $this->attempt(
            fn () => $this->sales->recordPayment($sale, $data['amount'], $data['paid_date'], PaymentMethod::from($data['method']), $data['notes'] ?? null, $request->user()),
            'Pembayaran tercatat.',
        );
    }

    public function deliver(EggSale $sale): RedirectResponse
    {
        return $this->attempt(fn () => $this->sales->markDelivered($sale), 'Telur ditandai sudah diserahkan.');
    }

    private function canCancel(EggSale $sale): bool
    {
        return match ($sale->status) {
            DocumentStatus::Draft => Gate::allows('kelola-penjualan'),
            // Penjualan yang sudah menerima uang tidak dibatalkan dari aplikasi (lihat EggSalesService::cancel).
            DocumentStatus::Posted => Gate::allows('batal-penjualan-diposting') && ! $sale->payments()->exists(),
            DocumentStatus::Cancelled => false,
        };
    }

    /**
     * Total dihitung ulang di server. Bila belum dibayar penuh, tanggal jatuh tempo wajib.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $saleable = array_map(fn (EggGrade $g) => $g->value, EggGrade::saleable());
        $data = $request->validate([
            'sale_date' => ['required', 'date', 'before_or_equal:today'],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'initial_payment' => ['nullable', 'numeric', 'min:0'],
            'initial_payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'due_date' => ['nullable', 'date', 'after_or_equal:sale_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.grade' => ['required', Rule::in($saleable)],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'lines.*.price_per_tray' => ['required', 'numeric', 'gt:0'],
        ], [], [
            'sale_date' => 'tanggal',
            'customer_id' => 'pelanggan',
            'discount' => 'diskon',
            'initial_payment' => 'dibayar sekarang',
            'due_date' => 'jatuh tempo',
            'lines.*.grade' => 'grade',
            'lines.*.quantity' => 'jumlah',
            'lines.*.price_per_tray' => 'harga per rak',
        ]);

        $data['discount'] = (string) ($data['discount'] ?? 0);
        $data['initial_payment'] = (string) ($data['initial_payment'] ?? 0);
        $totals = $this->sales->totals($data['lines'], $data['discount']);

        $errors = [];
        if (Decimal::cmp($totals['total'], '0') < 0) {
            $errors['discount'] = 'Diskon tidak boleh melebihi subtotal.';
        }
        if (Decimal::cmp($data['initial_payment'], $totals['total']) > 0) {
            $errors['initial_payment'] = 'Jumlah dibayar melebihi total.';
        }
        if (Decimal::cmp($data['initial_payment'], $totals['total']) < 0 && blank($data['due_date'] ?? null)) {
            $errors['due_date'] = 'Belum dibayar penuh. Isi tanggal jatuh tempo pelunasan.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $data['lines'] = array_map(fn (array $l): array => [
            'grade' => $l['grade'],
            'quantity' => (int) $l['quantity'],
            'price_per_tray' => $l['price_per_tray'],
            'line_total' => $l['line_total'],
        ], $totals['lines']);
        $data['subtotal'] = $totals['subtotal'];
        $data['total'] = $totals['total'];

        return $data;
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        $prices = $this->sales->pricesOn(Carbon::today());
        $stock = $this->inventory->stock();

        return [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'grades' => collect(EggGrade::saleable())->map(fn (EggGrade $g): array => [
                'value' => $g->value,
                'label' => $g->label(),
                'price' => $prices[$g->value] !== null ? (float) $prices[$g->value] : null,
                'stock' => $stock[$g->value],
            ]),
            'paymentMethods' => PaymentMethod::options(),
        ];
    }
}
