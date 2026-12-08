<?php

namespace Tests\Feature;

use App\Models\EggProduction;
use App\Models\EggSale;
use App\Models\FeedReceipt;
use App\Models\FeedUsage;
use App\Models\FlockCycle;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AppAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-08 09:00');
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoDataSeeder::class);
    }

    private function signInAs(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    public function test_guest_is_sent_to_login_page(): void
    {
        $this->get('/')->assertRedirect('/masuk');
        $this->get('/masuk')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    public function test_active_user_can_log_in(): void
    {
        $this->post('/masuk', ['email' => 'gudang@abmfarm.test', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::where('email', 'gudang@abmfarm.test')->update(['is_active' => false]);

        $this->post('/masuk', ['email' => 'gudang@abmfarm.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_owner_can_open_every_page(): void
    {
        $cycle = FlockCycle::first();
        $receipt = FeedReceipt::first();
        $posted = FeedUsage::where('status', 'diposting')->first();
        $draft = FeedUsage::where('status', 'draft')->first();
        $user = User::first();
        $egg = EggProduction::where('status', 'diposting')->firstOrFail();
        $eggDraft = EggProduction::where('status', 'draft')->firstOrFail();
        $sale = EggSale::where('status', 'diposting')->firstOrFail();
        $saleDraft = EggSale::where('status', 'draft')->firstOrFail();

        $urls = [
            '/', '/menu', '/siklus', '/siklus/baru', "/siklus/{$cycle->id}", "/siklus/{$cycle->id}/ubah", '/mutasi',
            '/penerimaan', '/penerimaan/baru', "/penerimaan/{$receipt->id}",
            '/pemakaian', '/pemakaian/baru', "/pemakaian/{$posted->id}", "/pemakaian/{$draft->id}/ubah",
            '/stok', '/stok/1',
            '/produksi-telur', '/produksi-telur/baru', "/produksi-telur/{$egg->id}", "/produksi-telur/{$eggDraft->id}/ubah",
            '/stok-telur', '/stok-telur/catat',
            '/penjualan', '/penjualan/baru', "/penjualan/{$sale->id}", "/penjualan/{$saleDraft->id}/ubah",
            '/master/pelanggan', '/master/pelanggan/baru', '/master/pelanggan/1/ubah', '/master/harga-telur',
            '/master/kandang', '/master/kandang/baru', '/master/kandang/1/ubah',
            '/master/bahan', '/master/bahan/baru', '/master/bahan/1/ubah',
            '/master/formulasi', '/master/formulasi/baru', '/master/formulasi/1/ubah',
            '/master/vendor', '/master/vendor/baru', '/master/vendor/1/ubah',
            '/master/pengguna', '/master/pengguna/baru', "/master/pengguna/{$user->id}/ubah",
        ];

        $this->signInAs('owner@abmfarm.test');
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_posted_documents_cannot_be_edited(): void
    {
        $receipt = FeedReceipt::where('status', 'diposting')->firstOrFail();

        $this->signInAs('owner@abmfarm.test')->get("/penerimaan/{$receipt->id}/ubah")->assertForbidden();
    }

    public function test_petugas_kandang_is_limited(): void
    {
        $this->signInAs('kandang@abmfarm.test');

        $this->get('/siklus')->assertOk();
        $this->get('/pemakaian/baru')->assertOk();
        $this->get('/penerimaan')->assertForbidden();
        $this->get('/master/pengguna')->assertForbidden();
        $this->get('/siklus/baru')->assertForbidden();
        $this->get('/master/kandang/baru')->assertForbidden();
    }

    public function test_petugas_kandang_does_not_see_costs(): void
    {
        $this->signInAs('kandang@abmfarm.test')->get('/')
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard')->where('can.lihat-biaya', false));
    }

    public function test_petugas_gudang_cannot_manage_users_or_population(): void
    {
        $this->signInAs('gudang@abmfarm.test');

        $this->get('/penerimaan/baru')->assertOk();
        $this->get('/master/vendor/baru')->assertOk();
        $this->get('/master/pengguna')->assertForbidden();
        $this->get('/siklus')->assertForbidden();
    }

    public function test_user_without_role_is_logged_out(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/masuk');
        $this->assertGuest();
    }
}
