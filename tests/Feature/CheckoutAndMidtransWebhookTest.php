<?php

namespace Tests\Feature;

use App\Mail\OrderFulfilledMail;
use App\Models\AppConfig;
use App\Models\AppRelease;
use App\Models\License;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CheckoutAndMidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $serverKey = 'SB-Mid-server-test-secret-key';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('midtrans.server_key', $this->serverKey);
        config()->set('midtrans.client_key', 'SB-Mid-client-test-key');
        config()->set('midtrans.is_production', false);
        config()->set('midtrans.snap_api_url', 'https://app.sandbox.midtrans.com/snap/v1/transactions');
        config()->set('midtrans.core_api_url', 'https://api.sandbox.midtrans.com/v2');

        AppConfig::current();
    }

    private function signMidtrans(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.$this->serverKey);
    }

    public function test_checkout_page_shows_active_package_and_hides_inactive_package(): void
    {
        $active = Package::factory()->create(['slug' => 'paket-aktif', 'name' => 'Paket Aktif', 'price_idr' => 49000]);
        $inactive = Package::factory()->inactive()->create(['slug' => 'paket-nonaktif']);

        $this->get('/checkout/'.$active->slug)
            ->assertOk()
            ->assertSee('Paket Aktif')
            ->assertSee('Rp 49.000');

        $this->get('/checkout/'.$inactive->slug)->assertNotFound();
    }

    public function test_checkout_creates_order_using_database_price_and_requests_midtrans_snap_token(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-mock-123456',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-mock-123456',
            ], 201),
        ]);

        $package = Package::factory()->create([
            'slug' => 'akses-90-hari',
            'name' => 'Akses 90 Hari',
            'duration_days' => 90,
            'price_idr' => 119000,
        ]);

        $response = $this->postJson('/checkout', [
            'package_id' => $package->id,
            'buyer_name' => 'Budi Santoso',
            'buyer_email' => 'BUDI@example.com',
            'buyer_whatsapp' => '081234567890',
            'agreed_terms' => true,
            'amount_idr' => 1000, // tampered client value must be ignored
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('snap_token', 'snap-token-mock-123456');

        $order = Order::query()->firstOrFail();
        $this->assertSame(119000, $order->amount_idr);
        $this->assertSame('budi@example.com', $order->buyer_email);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame('snap-token-mock-123456', $order->midtrans_snap_token);
        $this->assertNull($order->license_id);
        $this->assertMatchesRegularExpression('/^ARCM-\d{8}-[A-HJ-NP-Z2-9]{6}$/', $order->order_code);

        Http::assertSent(function ($request) use ($order): bool {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request['transaction_details']['order_id'] === $order->order_code
                && $request['transaction_details']['gross_amount'] === 119000;
        });
    }

    public function test_checkout_validates_required_fields_and_cleans_up_if_midtrans_fails(): void
    {
        $package = Package::factory()->create(['price_idr' => 49000]);

        $this->postJson('/checkout', [
            'package_id' => $package->id,
            'buyer_email' => 'invalid-email',
            'buyer_whatsapp' => '',
            'agreed_terms' => false,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['buyer_email', 'buyer_whatsapp', 'agreed_terms']);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'error_messages' => ['Midtrans unavailable'],
            ], 500),
        ]);

        $this->postJson('/checkout', [
            'package_id' => $package->id,
            'buyer_email' => 'user@example.com',
            'buyer_whatsapp' => '081234567890',
            'agreed_terms' => true,
        ])->assertStatus(502);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_webhook_rejects_invalid_signature_unknown_order_and_amount_mismatch(): void
    {
        $package = Package::factory()->create(['price_idr' => 49000]);
        $order = Order::factory()->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-SIGN01',
            'amount_idr' => 49000,
        ]);

        // Forged signature -> 403
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $order->order_code,
            'status_code' => '200',
            'gross_amount' => '49000.00',
            'signature_key' => 'forged-signature-hash',
            'transaction_status' => 'settlement',
        ])->assertStatus(403)
            ->assertJsonPath('code', 'INVALID_SIGNATURE');

        // Unknown order -> 404
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => 'ARCM-20261214-NONE99',
            'status_code' => '200',
            'gross_amount' => '49000.00',
            'signature_key' => $this->signMidtrans('ARCM-20261214-NONE99', '200', '49000.00'),
            'transaction_status' => 'settlement',
        ])->assertStatus(404)
            ->assertJsonPath('code', 'ORDER_NOT_FOUND');

        // Gross amount mismatch -> 422
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $order->order_code,
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'signature_key' => $this->signMidtrans($order->order_code, '200', '10000.00'),
            'transaction_status' => 'settlement',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'AMOUNT_MISMATCH');

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
        $this->assertDatabaseCount('licenses', 0);
    }

    public function test_webhook_settlement_issues_single_license_idempotently_and_sends_email(): void
    {
        Mail::fake();

        $package = Package::factory()->create([
            'name' => 'Akses 30 Hari',
            'duration_days' => 30,
            'is_lifetime' => false,
            'price_idr' => 49000,
        ]);

        $order = Order::factory()->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-PAID01',
            'buyer_email' => 'pembeli@example.com',
            'amount_idr' => 49000,
            'status' => Order::STATUS_PENDING,
        ]);

        $payload = [
            'order_id' => $order->order_code,
            'status_code' => '200',
            'gross_amount' => '49000.00',
            'signature_key' => $this->signMidtrans($order->order_code, '200', '49000.00'),
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_id' => 'midtrans-tx-001',
        ];

        // First settlement notification
        $this->postJson('/api/webhooks/midtrans', $payload)->assertOk();

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame('qris', $order->payment_type);
        $this->assertSame('midtrans-tx-001', $order->midtrans_transaction_id);
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->license_id);
        $this->assertNotNull($order->email_sent_at);
        $this->assertNull($order->email_error);

        $license = $order->license;
        $this->assertNotNull($license);
        $this->assertSame(License::STATUS_ACTIVE, $license->status);
        $this->assertSame(30, $license->duration_days);
        $this->assertFalse($license->is_lifetime);
        $this->assertNull($license->activated_at);
        $this->assertMatchesRegularExpression('/^ARCM-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', $license->license_key);

        Mail::assertSent(OrderFulfilledMail::class, 1);

        // Duplicate settlement webhook (must be 100% idempotent)
        $this->postJson('/api/webhooks/midtrans', $payload)->assertOk();

        $this->assertDatabaseCount('licenses', 1);
        $this->assertSame($license->id, $order->fresh()->license_id);
        Mail::assertSent(OrderFulfilledMail::class, 1);
    }

    public function test_webhook_refund_and_chargeback_automatically_revoke_license(): void
    {
        $package = Package::factory()->create(['price_idr' => 249000, 'is_lifetime' => true, 'duration_days' => null]);
        $license = License::factory()->lifetime()->activated()->create();
        $order = Order::factory()->paid($license)->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-RFND01',
            'amount_idr' => 249000,
        ]);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $order->order_code,
            'status_code' => '200',
            'gross_amount' => '249000.00',
            'signature_key' => $this->signMidtrans($order->order_code, '200', '249000.00'),
            'transaction_status' => 'refund',
            'payment_type' => 'qris',
            'transaction_id' => 'midtrans-tx-refund',
        ])->assertOk();

        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(License::STATUS_REVOKED, $license->fresh()->status);
        $this->assertNull($license->fresh()->session_token_hash);
    }

    public function test_webhook_returns_200_and_logs_email_error_when_smtp_fails(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->andThrow(new RuntimeException('SMTP connection timed out'));

        $package = Package::factory()->create(['price_idr' => 49000]);
        $order = Order::factory()->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-SMTP01',
            'amount_idr' => 49000,
            'status' => Order::STATUS_PENDING,
        ]);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $order->order_code,
            'status_code' => '200',
            'gross_amount' => '49000.00',
            'signature_key' => $this->signMidtrans($order->order_code, '200', '49000.00'),
            'transaction_status' => 'settlement',
            'payment_type' => 'gopay',
        ])->assertOk();

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertNotNull($order->license_id);
        $this->assertNull($order->email_sent_at);
        $this->assertStringContainsString('SMTP connection timed out', (string) $order->email_error);
    }

    public function test_order_status_page_polling_and_protected_apk_download(): void
    {
        Storage::fake('releases');
        config()->set('arcmove.releases_disk', 'releases');

        Storage::disk('releases')->put('releases/ArcMove-v2.0.0.apk', 'fake-apk-binary-content');
        $release = AppRelease::factory()->latest()->create([
            'version_code' => 2,
            'version_name' => '2.0.0',
            'file_path' => 'releases/ArcMove-v2.0.0.apk',
            'file_size_bytes' => 23,
            'sha256_checksum' => hash('sha256', 'fake-apk-binary-content'),
        ]);

        $package = Package::factory()->create(['price_idr' => 49000]);

        // 1. Pending order cannot download APK (403)
        $pendingOrder = Order::factory()->create([
            'package_id' => $package->id,
            'status' => Order::STATUS_PENDING,
        ]);

        $this->get('/order/'.$pendingOrder->access_token)
            ->assertOk()
            ->assertSee('Menunggu Konfirmasi Pembayaran');

        $this->getJson('/order/'.$pendingOrder->access_token.'/status')
            ->assertOk()
            ->assertJson([
                'status' => Order::STATUS_PENDING,
                'is_paid' => false,
                'has_license' => false,
            ]);

        $this->get('/order/'.$pendingOrder->access_token.'/download')
            ->assertForbidden();

        // 2. Paid order with active license can view key & download APK (200)
        $activeLicense = License::factory()->create(['license_key' => 'ARCM-2345-6789-ABCD']);
        $paidOrder = Order::factory()->paid($activeLicense)->create([
            'package_id' => $package->id,
        ]);

        $this->get('/order/'.$paidOrder->access_token)
            ->assertOk()
            ->assertSee('ARCM-2345-6789-ABCD')
            ->assertSee($release->sha256_checksum)
            ->assertSee('Download ArcMove Android (.apk)');

        $this->getJson('/order/'.$paidOrder->access_token.'/status')
            ->assertOk()
            ->assertJson([
                'status' => Order::STATUS_PAID,
                'is_paid' => true,
                'has_license' => true,
            ]);

        $downloadResponse = $this->get('/order/'.$paidOrder->access_token.'/download');
        $downloadResponse->assertOk();
        $downloadResponse->assertHeader('content-type', 'application/vnd.android.package-archive');
        $downloadResponse->assertDownload('ArcMove-v2.0.0.apk');

        // 3. Paid order whose license is revoked cannot download APK (403)
        $activeLicense->update(['status' => License::STATUS_REVOKED]);
        $this->get('/order/'.$paidOrder->access_token.'/download')
            ->assertForbidden();
    }

    public function test_paid_order_shows_email_reminder_and_protected_guide_pdf_download(): void
    {
        Storage::fake('releases');
        config()->set('arcmove.releases_disk', 'releases');
        config()->set('arcmove.guide_pdf_path', 'releases/Panduan-Penggunaan-ArcMove.pdf');

        $package = Package::factory()->create(['price_idr' => 49000]);

        $pendingOrder = Order::factory()->create([
            'package_id' => $package->id,
            'status' => Order::STATUS_PENDING,
        ]);

        $activeLicense = License::factory()->create(['license_key' => 'ARCM-GUIDE-1234-5678']);
        $paidOrder = Order::factory()->paid($activeLicense)->create([
            'package_id' => $package->id,
            'buyer_email' => 'pembeli.panduan@example.com',
        ]);

        // Before PDF is uploaded -> paid order returns 404 on guide download, pending returns 403
        $this->get('/order/'.$pendingOrder->access_token.'/guide')->assertForbidden();
        $this->get('/order/'.$paidOrder->access_token.'/guide')->assertNotFound();

        // Store PDF on private disk
        Storage::disk('releases')->put('releases/Panduan-Penggunaan-ArcMove.pdf', "%PDF-1.4\nArcMove Guide\n%%EOF");

        // Paid order page displays email reminder and Download Panduan PDF button
        $this->get('/order/'.$paidOrder->access_token)
            ->assertOk()
            ->assertSee('Key Lisensi Anda juga telah dikirim ke email')
            ->assertSee('pembeli.panduan@example.com')
            ->assertSee('Download Panduan PDF');

        // Paid order downloads PDF with application/pdf content-type
        $guideResponse = $this->get('/order/'.$paidOrder->access_token.'/guide');
        $guideResponse->assertOk();
        $guideResponse->assertHeader('content-type', 'application/pdf');
        $guideResponse->assertDownload('Panduan-Penggunaan-ArcMove.pdf');

        // Revoked license cannot download PDF
        $activeLicense->update(['status' => License::STATUS_REVOKED]);
        $this->get('/order/'.$paidOrder->access_token.'/guide')->assertForbidden();
    }

    public function test_pending_order_syncs_status_from_midtrans_core_api_and_stays_idempotent_with_webhook(): void
    {
        Mail::fake();

        $package = Package::factory()->create([
            'name' => 'Akses 30 Hari',
            'duration_days' => 30,
            'is_lifetime' => false,
            'price_idr' => 49000,
        ]);

        $order = Order::factory()->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-SYNC01',
            'buyer_email' => 'pembeli@example.com',
            'amount_idr' => 49000,
            'status' => Order::STATUS_PENDING,
            'midtrans_snap_token' => 'snap-token-sync-001',
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/ARCM-20261214-SYNC01/status' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, transaction is found',
                'transaction_id' => 'midtrans-sync-tx-001',
                'order_id' => 'ARCM-20261214-SYNC01',
                'gross_amount' => '49000.00',
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $this->getJson('/order/'.$order->access_token.'/status?sync=1')
            ->assertOk()
            ->assertJson([
                'status' => Order::STATUS_PAID,
                'is_paid' => true,
                'has_license' => true,
            ]);

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame('qris', $order->payment_type);
        $this->assertSame('midtrans-sync-tx-001', $order->midtrans_transaction_id);
        $this->assertNotNull($order->license_id);
        $this->assertDatabaseCount('licenses', 1);
        Mail::assertSent(OrderFulfilledMail::class, 1);

        // If Midtrans webhook arrives afterwards, it must stay idempotent without issuing a second license or email
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $order->order_code,
            'status_code' => '200',
            'gross_amount' => '49000.00',
            'signature_key' => $this->signMidtrans($order->order_code, '200', '49000.00'),
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_id' => 'midtrans-sync-tx-001',
        ])->assertOk();

        $this->assertDatabaseCount('licenses', 1);
        Mail::assertSent(OrderFulfilledMail::class, 1);
    }

    public function test_pending_order_status_sync_handles_midtrans_404_and_amount_mismatch_safely(): void
    {
        $package = Package::factory()->create(['price_idr' => 49000]);

        $notFoundOrder = Order::factory()->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-SYNC44',
            'amount_idr' => 49000,
            'status' => Order::STATUS_PENDING,
            'midtrans_snap_token' => 'snap-token-404',
        ]);

        $mismatchOrder = Order::factory()->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-SYNC99',
            'amount_idr' => 49000,
            'status' => Order::STATUS_PENDING,
            'midtrans_snap_token' => 'snap-token-mismatch',
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/ARCM-20261214-SYNC44/status' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 200),
            'https://api.sandbox.midtrans.com/v2/ARCM-20261214-SYNC99/status' => Http::response([
                'status_code' => '200',
                'order_id' => 'ARCM-20261214-SYNC99',
                'gross_amount' => '1000.00',
                'transaction_status' => 'settlement',
            ], 200),
        ]);

        $this->getJson('/order/'.$notFoundOrder->access_token.'/status?sync=1')
            ->assertOk()
            ->assertJson(['status' => Order::STATUS_PENDING, 'is_paid' => false]);

        $this->getJson('/order/'.$mismatchOrder->access_token.'/status?sync=1')
            ->assertOk()
            ->assertJson(['status' => Order::STATUS_PENDING, 'is_paid' => false]);

        $this->assertDatabaseCount('licenses', 0);
    }

    public function test_admin_can_manually_sync_order_status_from_midtrans(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $package = Package::factory()->create(['price_idr' => 119000, 'duration_days' => 90]);
        $order = Order::factory()->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-ADMSYN',
            'amount_idr' => 119000,
            'status' => Order::STATUS_PENDING,
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/ARCM-20261214-ADMSYN/status' => Http::response([
                'status_code' => '200',
                'order_id' => 'ARCM-20261214-ADMSYN',
                'gross_amount' => '119000.00',
                'payment_type' => 'bank_transfer',
                'transaction_id' => 'midtrans-admin-sync-01',
                'transaction_status' => 'settlement',
            ], 200),
        ]);

        $this->actingAs($admin)
            ->post('/admin/orders/'.$order->id.'/sync-status')
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertNotNull($order->license_id);
        Mail::assertSent(OrderFulfilledMail::class, 1);
    }

    public function test_checkout_sends_x_append_notification_header_only_for_public_https_urls(): void
    {
        $package = Package::factory()->create(['price_idr' => 49000]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-header-check',
            ], 201),
        ]);

        // Public HTTPS URL -> header X-Append-Notification sent
        config()->set('app.url', 'https://arcmove.web.id');
        url()->forceRootUrl('https://arcmove.web.id');

        $this->postJson('/checkout', [
            'package_id' => $package->id,
            'buyer_email' => 'https@example.com',
            'buyer_whatsapp' => '081234567890',
            'agreed_terms' => true,
        ])->assertCreated();

        Http::assertSent(function ($request): bool {
            return $request->hasHeader('X-Append-Notification', 'https://arcmove.web.id/api/webhooks/midtrans');
        });

        // Localhost URL -> header must not be sent
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-local-check',
            ], 201),
        ]);

        config()->set('app.url', 'http://localhost');
        url()->forceRootUrl('http://localhost');

        $this->postJson('/checkout', [
            'package_id' => $package->id,
            'buyer_email' => 'local@example.com',
            'buyer_whatsapp' => '081234567891',
            'agreed_terms' => true,
        ])->assertCreated();

        Http::assertSent(function ($request): bool {
            return ! $request->hasHeader('X-Append-Notification');
        });

        url()->forceRootUrl(null);
    }
}
