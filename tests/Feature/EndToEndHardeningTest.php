<?php

namespace Tests\Feature;

use App\Mail\OrderFulfilledMail;
use App\Models\License;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\Ed25519LicenseSigner;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EndToEndHardeningTest extends TestCase
{
    use RefreshDatabase;

    private string $serverKey = 'SB-Mid-server-e2e-super-secret';

    private string $privateKey;

    private string $publicKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $keys = Ed25519LicenseSigner::generateKeyPair();
        $this->privateKey = $keys['private_key'];
        $this->publicKey = $keys['public_key'];

        config()->set('arcmove.ed25519_private_key', $this->privateKey);
        config()->set('arcmove.ed25519_public_key', $this->publicKey);
        config()->set('arcmove.offline_grace_hours', 48);
        config()->set('arcmove.releases_disk', 'releases');
        config()->set('arcmove.releases_dir', 'releases');
        config()->set('app.url', 'https://arcmove.web.id');

        config()->set('midtrans.server_key', $this->serverKey);
        config()->set('midtrans.client_key', 'SB-Mid-client-e2e-public');
        config()->set('midtrans.is_production', false);
        config()->set('midtrans.snap_api_url', 'https://app.sandbox.midtrans.com/snap/v1/transactions');
    }

    public function test_full_end_to_end_lifecycle_across_all_modules(): void
    {
        Storage::fake('releases');
        Mail::fake();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-e2e-001',
            ], 201),
        ]);

        $admin = User::query()->where('email', config('arcmove.admin_email'))->firstOrFail();

        // 1. Admin uploads official APK release
        $apkBinary = 'arcmove-official-arm64-release-v2-2-0';
        $apkUpload = UploadedFile::fake()->createWithContent('ArcMove-v2.2.0.apk', $apkBinary);

        $this->actingAs($admin)
            ->post('/admin/releases', [
                'version_code' => 6,
                'version_name' => '2.2.0',
                'apk_file' => $apkUpload,
                'release_notes' => 'Rilis produksi stabil.',
                'set_as_latest' => '1',
            ])
            ->assertRedirect(route('admin.releases.index'));

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));

        // 2. Guest checks out 30-day package
        $package = Package::query()->where('slug', 'akses-30-hari')->firstOrFail();

        $checkoutRes = $this->postJson('/checkout', [
            'package_id' => $package->id,
            'buyer_name' => 'Andi Pratama',
            'buyer_email' => 'andi@example.com',
            'buyer_whatsapp' => '081234567899',
            'agreed_terms' => true,
        ])->assertCreated();

        $orderCode = (string) $checkoutRes->json('order_code');
        $accessToken = (string) $checkoutRes->json('access_token');

        // 3. Before settlement, APK download is forbidden
        $this->get("/order/{$accessToken}/download")->assertForbidden();

        // 4. Midtrans sends settlement webhook (twice -> idempotent)
        $grossAmount = number_format($package->price_idr, 2, '.', '');
        $settlementPayload = [
            'order_id' => $orderCode,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $orderCode.'200'.$grossAmount.$this->serverKey),
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_id' => 'tx-e2e-settlement',
        ];

        $this->postJson('/api/webhooks/midtrans', $settlementPayload)->assertOk();
        $this->postJson('/api/webhooks/midtrans', $settlementPayload)->assertOk();

        $this->assertDatabaseCount('licenses', 1);
        Mail::assertSent(OrderFulfilledMail::class, 1);

        $order = Order::query()->with('license')->where('order_code', $orderCode)->firstOrFail();
        $license = $order->license;
        $this->assertNotNull($license);

        // 5. Buyer looks up order and downloads protected APK
        $this->post('/cek-pesanan', [
            'order_code' => $orderCode,
            'buyer_email' => 'andi@example.com',
        ])->assertRedirect(route('order.show', ['accessToken' => $accessToken]));

        $this->get("/order/{$accessToken}")
            ->assertOk()
            ->assertSee($license->license_key)
            ->assertSee('v2.2.0');

        $this->get("/order/{$accessToken}/download")
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.android.package-archive')
            ->assertDownload('ArcMove-v2.2.0.apk');

        // 6. Android Device A activates license & verifies Ed25519 signature
        $deviceA = hash('sha256', 'android-device-a');
        $deviceB = hash('sha256', 'android-device-b');

        $activateRes = $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceA,
            'device_model' => 'Pixel 8 Pro',
            'app_version_code' => 6,
        ], [
            'User-Agent' => 'ArcMoveAndroid/2.2',
            'Accept' => 'application/json',
        ])->assertOk()
            ->assertJsonPath('plan', 'FULL')
            ->assertJsonPath('app_config.latest_version_name', '2.2.0');

        $sessionTokenA = (string) $activateRes->json('session_token');
        $signedPayload = $activateRes->json('signed_offline_payload');
        $signer = new Ed25519LicenseSigner;
        $this->assertTrue($signer->verify($signedPayload['payload'], $signedPayload['signature'], $this->publicKey));

        // 7. Device A verifies Bearer token
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceA,
            'app_version_code' => 6,
        ], [
            'User-Agent' => 'ArcMoveAndroid/2.2',
            'Accept' => 'application/json',
            'Authorization' => "Bearer {$sessionTokenA}",
        ])->assertOk();

        // 8. Device B is blocked by 1-device lock
        $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceB,
            'device_model' => 'Samsung S24',
            'app_version_code' => 6,
        ], [
            'User-Agent' => 'ArcMoveAndroid/2.2',
            'Accept' => 'application/json',
        ])->assertStatus(403)
            ->assertJsonPath('code', 'DEVICE_MISMATCH');

        // 9. Admin performs Reset Device -> Device A invalidated, Device B can activate
        $originalExpiry = $license->fresh()->expires_at?->utc()->toIso8601ZuluString();

        $this->actingAs($admin)
            ->post(route('admin.licenses.reset-device', $license))
            ->assertSessionHas('success');

        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceA,
            'app_version_code' => 6,
        ], [
            'User-Agent' => 'ArcMoveAndroid/2.2',
            'Accept' => 'application/json',
            'Authorization' => "Bearer {$sessionTokenA}",
        ])->assertStatus(401)
            ->assertJsonPath('code', 'INVALID_SESSION');

        $activateB = $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceB,
            'device_model' => 'Samsung S24',
            'app_version_code' => 6,
        ], [
            'User-Agent' => 'ArcMoveAndroid/2.2',
            'Accept' => 'application/json',
        ])->assertOk()
            ->assertJsonPath('expires_at', $originalExpiry);

        $sessionTokenB = (string) $activateB->json('session_token');

        // 10. Refund webhook auto-revokes license and blocks both Android API and APK download
        $refundPayload = [
            'order_id' => $orderCode,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $orderCode.'200'.$grossAmount.$this->serverKey),
            'transaction_status' => 'refund',
            'payment_type' => 'qris',
            'transaction_id' => 'tx-e2e-refund',
        ];

        $this->postJson('/api/webhooks/midtrans', $refundPayload)->assertOk();

        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(License::STATUS_REVOKED, $license->fresh()->status);

        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceB,
            'app_version_code' => 6,
        ], [
            'User-Agent' => 'ArcMoveAndroid/2.2',
            'Accept' => 'application/json',
            'Authorization' => "Bearer {$sessionTokenB}",
        ])->assertStatus(401);

        $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceB,
            'device_model' => 'Samsung S24',
            'app_version_code' => 6,
        ], [
            'User-Agent' => 'ArcMoveAndroid/2.2',
            'Accept' => 'application/json',
        ])->assertStatus(403)
            ->assertJsonPath('code', 'LICENSE_REVOKED');

        $this->get("/order/{$accessToken}/download")->assertForbidden();
    }

    public function test_security_headers_seo_tags_robots_and_no_secret_leakage(): void
    {
        $package = Package::query()->firstOrFail();
        $license = License::factory()->activated()->create();
        $order = Order::factory()->paid($license)->create(['package_id' => $package->id]);

        // Storefront security headers & SEO OpenGraph
        $home = $this->get('/');
        $home->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertSee('property="og:title"', false)
            ->assertSee('images/arcmove-logo.png', false)
            ->assertDontSee($this->serverKey)
            ->assertDontSee($this->privateKey);

        // Checkout & Order pages must be noindex and never leak server secrets or session hash
        $this->get('/checkout/'.$package->slug)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertSee('content="noindex, nofollow"', false)
            ->assertDontSee($this->serverKey)
            ->assertDontSee($this->privateKey);

        $this->get('/order/'.$order->access_token)
            ->assertOk()
            ->assertSee('content="noindex, nofollow"', false)
            ->assertDontSee($this->serverKey)
            ->assertDontSee($this->privateKey)
            ->assertDontSee((string) $license->session_token_hash);

        // robots.txt protects private/admin/api paths
        $robots = (string) file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /order/', $robots);
        $this->assertStringContainsString('Disallow: /api/', $robots);

        // Ensure public/hot does not exist in production-ready repo
        $this->assertFileDoesNotExist(public_path('hot'));
    }

    public function test_custom_error_pages_render_cleanly(): void
    {
        $this->get('/halaman-yang-tidak-pernah-ada')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan');

        foreach (['403', '404', '500', '503'] as $code) {
            $html = view("errors.{$code}", [
                'exception' => new HttpException((int) $code, ''),
            ])->render();

            $this->assertStringContainsString("HTTP {$code}", $html);
            $this->assertStringContainsString('Kembali ke Beranda', $html);
        }
    }
}
