<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Models\FeedItem;
use App\Models\FeedReceipt;
use App\Models\FeedReceiptLine;
use App\Models\Vendor;
use App\Services\FeedInventoryService;
use App\Support\DocumentNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FeedReceiptController extends Controller
{
    public function __construct(private FeedInventoryService $inventory) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $receipts = FeedReceipt::with(['vendor', 'lines.feedItem'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('receipt_date')->orderByDesc('id')
            ->paginate(20)->withQueryString()
            ->through(fn (FeedReceipt $r): array => [
                'id' => $r->id,
                'number' => $r->number,
                'date' => $r->receipt_date->toDateString(),
                'vendor' => $r->vendor?->name,
                'status' => $r->status->value,
                'status_label' => $r->status->label(),
                'total' => $r->status === DocumentStatus::Posted ? (float) $r->total_amount : null,
                'summary' => $r->lines->map(fn (FeedReceiptLine $l) => $l->feedItem->name)->implode(', '),
                'total_kg' => (float) $r->lines->sum('quantity'),
            ]);

        return Inertia::render('Receipts/Index', ['receipts' => $receipts, 'status' => $status]);
    }

    public function create(): Response
    {
        return Inertia::render('Receipts/Form', ['receipt' => null, ...$this->formOptions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $receipt = DB::transaction(function () use ($data, $request): FeedReceipt {
            $receipt = FeedReceipt::create([
                ...collect($data)->except('lines')->all(),
                'number' => DocumentNumber::next('PNR', 'feed_receipts', Carbon::parse($data['receipt_date'])),
                'status' => DocumentStatus::Draft,
                'created_by' => $request->user()->id,
            ]);
            $receipt->lines()->createMany($data['lines']);

            return $receipt;
        });

        return redirect()->route('penerimaan.show', $receipt)->with('success', 'Draft penerimaan tersimpan. Periksa lalu posting.');
    }

    public function show(FeedReceipt $receipt): Response
    {
        $receipt->load(['vendor', 'lines.feedItem', 'lines.batch']);

        return Inertia::render('Receipts/Show', [
            'receipt' => [
                ...$this->present($receipt),
                'invoice_number' => $receipt->invoice_number,
                'invoice_date' => $receipt->invoice_date?->toDateString(),
                'posted_at' => $receipt->posted_at?->format('d/m/Y H:i'),
                'cancel_reason' => $receipt->cancel_reason,
                'notes' => $receipt->notes,
                'lines' => $receipt->lines->map(fn (FeedReceiptLine $l): array => [
                    'id' => $l->id,
                    'item' => $l->feedItem->name,
                    'unit' => $l->feedItem->unit,
                    'quantity' => (float) $l->quantity,
                    'unit_price' => (float) $l->unit_price,
                    'extra_cost' => (float) $l->extra_cost,
                    'line_total' => (float) $l->line_total,
                    'batch' => $l->batch?->batch_number,
                ]),
            ],
            'permissions' => [
                'edit' => $receipt->isDraft() && Gate::allows('kelola-penerimaan'),
                'post' => $receipt->isDraft() && Gate::allows('kelola-penerimaan'),
                'cancel' => $this->canCancel($receipt),
            ],
        ]);
    }

    public function edit(FeedReceipt $receipt): Response
    {
        abort_unless($receipt->isDraft(), 403, 'Dokumen yang sudah diposting tidak dapat diubah.');
        $receipt->load('lines');

        return Inertia::render('Receipts/Form', [
            'receipt' => [
                'id' => $receipt->id,
                'number' => $receipt->number,
                'receipt_date' => $receipt->receipt_date->toDateString(),
                'vendor_id' => $receipt->vendor_id,
                'invoice_number' => $receipt->invoice_number,
                'invoice_date' => $receipt->invoice_date?->toDateString(),
                'notes' => $receipt->notes,
                'lines' => $receipt->lines->map(fn (FeedReceiptLine $l): array => [
                    'feed_item_id' => $l->feed_item_id,
                    'quantity' => (float) $l->quantity,
                    'unit_price' => (float) $l->unit_price,
                    'extra_cost' => (float) $l->extra_cost,
                ]),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, FeedReceipt $receipt): RedirectResponse
    {
        abort_unless($receipt->isDraft(), 403);
        $data = $this->validated($request);

        DB::transaction(function () use ($receipt, $data): void {
            $receipt->update(collect($data)->except('lines')->all());
            $receipt->lines()->delete();
            $receipt->lines()->createMany($data['lines']);
        });

        return redirect()->route('penerimaan.show', $receipt)->with('success', 'Draft penerimaan diperbarui.');
    }

    public function post(Request $request, FeedReceipt $receipt): RedirectResponse
    {
        return $this->attempt(
            fn () => $this->inventory->postReceipt($receipt, $request->user()),
            'Penerimaan diposting. Batch FIFO terbentuk.',
        );
    }

    public function cancel(Request $request, FeedReceipt $receipt): RedirectResponse
    {
        abort_unless($this->canCancel($receipt), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->attempt(
            fn () => $this->inventory->cancelReceipt($receipt, $data['reason'], $request->user()),
            'Penerimaan dibatalkan.',
        );
    }

    private function canCancel(FeedReceipt $receipt): bool
    {
        return match ($receipt->status) {
            DocumentStatus::Draft => Gate::allows('kelola-penerimaan'),
            DocumentStatus::Posted => Gate::allows('batal-penerimaan-diposting'),
            DocumentStatus::Cancelled => false,
        };
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'receipt_date' => ['required', 'date', 'before_or_equal:today'],
            'vendor_id' => ['nullable', Rule::exists('vendors', 'id')],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'invoice_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.feed_item_id' => ['required', 'distinct', Rule::exists('feed_items', 'id')->where('is_active', true)],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.extra_cost' => ['nullable', 'numeric', 'min:0'],
        ], [], [
            'lines.*.feed_item_id' => 'bahan',
            'lines.*.quantity' => 'jumlah',
            'lines.*.unit_price' => 'harga',
            'lines.*.extra_cost' => 'biaya tambahan',
        ]);

        $data['lines'] = array_map(
            fn (array $line): array => [...$line, 'extra_cost' => $line['extra_cost'] ?? 0],
            $data['lines'],
        );

        return $data;
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'items' => FeedItem::where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit']),
            'vendors' => Vendor::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ];
    }

    /** @return array<string, mixed> */
    private function present(FeedReceipt $r): array
    {
        return [
            'id' => $r->id,
            'number' => $r->number,
            'date' => $r->receipt_date->toDateString(),
            'vendor' => $r->vendor?->name,
            'status' => $r->status->value,
            'status_label' => $r->status->label(),
            'total' => (float) $r->total_amount,
        ];
    }
}
