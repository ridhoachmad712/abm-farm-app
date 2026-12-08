<?php

namespace Tests\Feature;

use App\Models\FeedReceipt;
use App\Models\FeedUsage;
use App\Models\FlockCycle;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-08 09:00');
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoDataSeeder::class);
    }

    private function as(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    public function test_root_redirects_to_panel(): void
    {
        $this->get('/')->assertRedirect('/admin');
    }

    public function test_owner_can_open_every_page(): void
    {
        $cycle = FlockCycle::first();
        $receipt = FeedReceipt::first();
        $usage = FeedUsage::where('status', 'diposting')->first();
        $draft = FeedUsage::where('status', 'draft')->first();

        $urls = [
            '/admin', '/admin/houses', '/admin/vendors', '/admin/feed-items', '/admin/feed-formulations', '/admin/users',
            '/admin/flock-cycles', '/admin/flock-cycles/create', "/admin/flock-cycles/{$cycle->id}", "/admin/flock-cycles/{$cycle->id}/edit",
            '/admin/flock-movements',
            '/admin/feed-receipts', '/admin/feed-receipts/create', "/admin/feed-receipts/{$receipt->id}",
            '/admin/feed-usages', '/admin/feed-usages/create', "/admin/feed-usages/{$usage->id}", "/admin/feed-usages/{$draft->id}/edit",
            '/admin/inventory-batches',
        ];
        $this->as('owner@abmfarm.test');
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_posted_documents_cannot_be_edited(): void
    {
        $receipt = FeedReceipt::first();
        $this->as('owner@abmfarm.test')->get("/admin/feed-receipts/{$receipt->id}/edit")->assertForbidden();
    }

    public function test_petugas_kandang_is_limited(): void
    {
        $this->as('kandang@abmfarm.test');
        $this->get('/admin/flock-cycles')->assertOk();
        $this->get('/admin/feed-usages/create')->assertOk();
        $this->get('/admin/feed-receipts')->assertForbidden();
        $this->get('/admin/inventory-batches')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/flock-cycles/create')->assertForbidden();
    }

    public function test_petugas_gudang_cannot_manage_users_or_population(): void
    {
        $this->as('gudang@abmfarm.test');
        $this->get('/admin/feed-receipts/create')->assertOk();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/flock-cycles')->assertForbidden();
    }

    public function test_user_without_role_cannot_enter_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }
}
