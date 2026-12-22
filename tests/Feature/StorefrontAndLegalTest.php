<?php

namespace Tests\Feature;

use App\Models\AppConfig;
use App\Models\License;
use App\Models\Order;
use App\Models\Package;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class StorefrontAndLegalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        RateLimiter::clear('order-lookup');
    }

    public function test_landing_page_renders_active_packages_and_dynamic_contacts(): void
    {
        AppConfig::current()->update([
            'support_email' => 'cs@arcmove.web.id',
            'support_whatsapp' => '628999888777',
        ]);

        Package::factory()->inactive()->create([
            'name' => 'Paket Tersembunyi',
            'slug' => 'paket-tersembunyi',
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Akses 30 Hari')
            ->assertSee('Akses 90 Hari')
            ->assertSee('Akses Lifetime')
            ->assertDontSee('Paket Tersembunyi')
            ->assertSee('cs@arcmove.web.id')
            ->assertSee('628999888777')
            ->assertSee('Analisis Papan Catur Instan dengan 3 Panah Langkah Terbaik')
            ->assertSee('Analisis Real-Time')
            ->assertSee('78% Terbaik #1')
            ->assertSee('71% Alternatif #2')
            ->assertSee('64% Alternatif #3')
            ->assertDontSee('Depth 22');
    }

    public function test_all_three_midtrans_legal_pages_render_with_support_contacts(): void
    {
        AppConfig::current()->update([
            'support_email' => 'legal@arcmove.web.id',
            'support_whatsapp' => '628111222333',
        ]);

        $this->get('/syarat-ketentuan')
            ->assertOk()
            ->assertSee('Syarat &amp; Ketentuan', false)
            ->assertSee('legal@arcmove.web.id');

        $this->get('/kebijakan-privasi')
            ->assertOk()
            ->assertSee('Kebijakan Privasi')
            ->assertSee('legal@arcmove.web.id');

        $this->get('/kebijakan-refund')
            ->assertOk()
            ->assertSee('Kebijakan Refund')
            ->assertSee('628111222333');
    }

    public function test_order_lookup_redirects_on_match_and_shows_error_on_mismatch(): void
    {
        $package = Package::query()->firstOrFail();
        $order = Order::factory()->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-ABC123',
            'buyer_email' => 'pembeli@example.com',
        ]);

        $this->get('/cek-pesanan')->assertOk()->assertSee('Cek Pesanan');

        $this->post('/cek-pesanan', [
            'order_code' => 'arcm-20261214-abc123',
            'buyer_email' => 'PEMBELI@EXAMPLE.COM',
        ])->assertRedirect(route('order.show', ['accessToken' => $order->access_token]));

        $this->post('/cek-pesanan', [
            'order_code' => 'ARCM-20261214-ABC123',
            'buyer_email' => 'salah@example.com',
        ])->assertSessionHasErrors('order_code');

        // Also supports pasted # prefix / Unicode whitespace and lookup by License Key + matching email
        $license = License::factory()->create(['license_key' => 'ARCM-2345-6789-ABCD']);
        $paidOrder = Order::factory()->paid($license)->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-KEY123',
            'buyer_email' => 'pemilik@example.com',
        ]);

        $this->post('/cek-pesanan', [
            'order_code' => " #arcm-20261214-key123\u{00A0} ",
            'buyer_email' => " PEMILIK@EXAMPLE.COM\u{200B} ",
        ])->assertRedirect(route('order.show', ['accessToken' => $paidOrder->access_token]));

        $this->post('/cek-pesanan', [
            'order_code' => 'arcm-2345-6789-abcd',
            'buyer_email' => 'pemilik@example.com',
        ])->assertRedirect(route('order.show', ['accessToken' => $paidOrder->access_token]));

        $this->post('/cek-pesanan', [
            'order_code' => 'ARCM-2345-6789-ABCD',
            'buyer_email' => 'oranglain@example.com',
        ])->assertSessionHasErrors('order_code');
    }

    public function test_order_lookup_enforces_rate_limiter(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/cek-pesanan', [
                'order_code' => 'ARCM-20261214-NONE99',
                'buyer_email' => 'nope@example.com',
            ])->assertSessionHasErrors('order_code');
        }

        $this->post('/cek-pesanan', [
            'order_code' => 'ARCM-20261214-NONE99',
            'buyer_email' => 'nope@example.com',
        ])->assertStatus(429);
    }
}
