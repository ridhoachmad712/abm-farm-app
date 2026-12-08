<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\FeedItem;
use App\Models\FeedReceipt;
use App\Models\FeedUsage;
use App\Models\InventoryBatch;
use App\Services\FeedInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedFifoTest extends TestCase
{
    use RefreshDatabase;

    private FeedInventoryService $svc;

    private FeedItem $jagung;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(FeedInventoryService::class);
        $this->jagung = FeedItem::create(['name' => 'Jagung', 'unit' => 'kg']);
    }

    private function receive(string $date, string $qty, string $price, string $extra = '0'): FeedReceipt
    {
        $r = FeedReceipt::create(['number' => 'PNR-'.uniqid(), 'receipt_date' => $date]);
        $r->lines()->create(['feed_item_id' => $this->jagung->id, 'quantity' => $qty, 'unit_price' => $price, 'extra_cost' => $extra]);

        return $this->svc->postReceipt($r);
    }

    private function use(string $date, string $qty): FeedUsage
    {
        $u = FeedUsage::create(['number' => 'PMK-'.uniqid(), 'usage_date' => $date]);
        $u->lines()->create(['feed_item_id' => $this->jagung->id, 'actual_quantity' => $qty]);

        return $u;
    }

    public function test_posting_receipt_creates_batch_with_its_own_cost(): void
    {
        $r = $this->receive('2026-12-01', '3000', '6000');

        $this->assertSame(DocumentStatus::Posted, $r->status);
        $this->assertSame('18000000.00', $r->total_amount);
        $batch = InventoryBatch::sole();
        $this->assertSame('3000.000', $batch->quantity_remaining);
        $this->assertSame('6000.0000', $batch->unit_cost);
    }

    public function test_extra_cost_is_included_in_unit_cost(): void
    {
        $this->receive('2026-12-01', '1000', '6000', '150000');

        $this->assertSame('6150.0000', InventoryBatch::sole()->unit_cost);
    }

    public function test_fifo_example_from_requirements_document(): void
    {
        // Batch lama tinggal 50 kg @6.000, batch baru 1.000 kg @6.800, pakai 100 kg.
        $this->receive('2026-12-01', '3000', '6000');
        $this->svc->postUsage($this->use('2026-12-02', '2950'));
        $this->receive('2026-12-03', '1000', '6800');

        $usage = $this->svc->postUsage($this->use('2026-12-04', '100'));

        $this->assertSame('640000.00', $usage->total_cost);
        $allocs = $usage->lines()->first()->allocations()->orderBy('id')->get();
        $this->assertCount(2, $allocs);
        $this->assertSame(['50.000', '300000.00'], [$allocs[0]->quantity, $allocs[0]->cost]);
        $this->assertSame(['50.000', '340000.00'], [$allocs[1]->quantity, $allocs[1]->cost]);
        $this->assertSame('950.000', InventoryBatch::orderByDesc('id')->first()->quantity_remaining);
        $this->assertSame('habis', InventoryBatch::orderBy('id')->first()->status);
    }

    public function test_usage_rejected_when_stock_insufficient_and_nothing_changes(): void
    {
        $this->receive('2026-12-01', '100', '6000');
        $usage = $this->use('2026-12-02', '150');

        try {
            $this->svc->postUsage($usage);
            $this->fail('Seharusnya ditolak');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('tidak cukup', $e->getMessage());
        }

        $this->assertSame(DocumentStatus::Draft, $usage->fresh()->status);
        $this->assertSame('100.000', InventoryBatch::sole()->quantity_remaining);
    }

    public function test_usage_cannot_take_batch_received_after_usage_date(): void
    {
        $this->receive('2026-12-05', '1000', '6000');

        $this->expectException(BusinessRuleException::class);
        $this->svc->postUsage($this->use('2026-12-04', '10'));
    }

    public function test_cancel_usage_restores_batches(): void
    {
        $this->receive('2026-12-01', '100', '6000');
        $usage = $this->svc->postUsage($this->use('2026-12-02', '100'));
        $this->assertSame('0.000', InventoryBatch::sole()->quantity_remaining);

        $this->svc->cancelUsage($usage, 'Salah input');

        $this->assertSame(DocumentStatus::Cancelled, $usage->fresh()->status);
        $batch = InventoryBatch::sole();
        $this->assertSame('100.000', $batch->quantity_remaining);
        $this->assertSame('aktif', $batch->status);
        $this->assertSame(1, $usage->lines()->first()->allocations()->count(), 'Jejak alokasi tetap ada');
    }

    public function test_cannot_cancel_receipt_whose_batch_was_used(): void
    {
        $r = $this->receive('2026-12-01', '100', '6000');
        $this->svc->postUsage($this->use('2026-12-02', '10'));

        $this->expectException(BusinessRuleException::class);
        $this->svc->cancelReceipt($r, 'Salah faktur');
    }

    public function test_cancel_requires_reason_and_posted_document_cannot_be_reposted(): void
    {
        $r = $this->receive('2026-12-01', '100', '6000');

        $this->expectException(BusinessRuleException::class);
        $this->svc->postReceipt($r);
    }
}
