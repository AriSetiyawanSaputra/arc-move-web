<?php

namespace Tests\Feature\Admin;

use App\Mail\OrderFulfilledMail;
use App\Models\AppConfig;
use App\Models\AppRelease;
use App\Models\License;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Test',
            'email' => 'admin@arcmove.web.id',
            'password' => 'SecretPass#2026!',
        ]);

        AppConfig::current();
        RateLimiter::clear('admin-login');
    }

    public function test_guest_cannot_access_admin_routes_and_no_public_registration_exists(): void
    {
        foreach (['/admin', '/admin/licenses', '/admin/orders', '/admin/packages', '/admin/releases', '/admin/settings'] as $uri) {
            $this->get($uri)->assertRedirect(route('admin.login'));
        }

        $this->get('/register')->assertNotFound();
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_admin_can_login_logout_and_login_is_rate_limited(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Masuk ke Panel Admin');

        // 5 failed attempts trigger rate limit on 6th
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'wrong@arcmove.web.id',
                'password' => 'invalid-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/admin/login', [
            'email' => 'wrong@arcmove.web.id',
            'password' => 'invalid-password',
        ])->assertStatus(429);

        // Valid login with different email succeeds
        $this->post('/admin/login', [
            'email' => $this->admin->email,
            'password' => 'SecretPass#2026!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin);

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_dashboard_renders_metrics_and_recent_activity(): void
    {
        $package = Package::factory()->create(['price_idr' => 119000]);
        $license = License::factory()->activated()->create(['license_key' => 'ARCM-DASH-2345-6789']);
        Order::factory()->paid($license)->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-DASH01',
            'amount_idr' => 119000,
        ]);
        AppRelease::factory()->latest()->create(['version_code' => 4, 'version_name' => '2.0.4']);

        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Rp 119.000')
            ->assertSee('ARCM-20261214-DASH01')
            ->assertSee('ARCM-DASH-2345-6789')
            ->assertSee('v2.0.4');
    }

    public function test_admin_can_create_reset_extend_and_revoke_licenses(): void
    {
        // Create manual 90-day license
        $this->actingAs($this->admin)
            ->post('/admin/licenses', [
                'preset' => '90',
                'notes' => 'Pembeli manual WA',
            ])
            ->assertRedirect(route('admin.licenses.index'))
            ->assertSessionHas('success');

        $manualLicense = License::query()->firstOrFail();
        $this->assertSame(90, $manualLicense->duration_days);
        $this->assertFalse($manualLicense->is_lifetime);
        $this->assertSame('Pembeli manual WA', $manualLicense->notes);
        $this->assertMatchesRegularExpression('/^ARCM-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', $manualLicense->license_key);

        // Create lifetime license
        $this->actingAs($this->admin)
            ->post('/admin/licenses', [
                'preset' => 'lifetime',
                'notes' => 'Partner testing',
            ])
            ->assertRedirect(route('admin.licenses.index'));

        $this->assertDatabaseHas('licenses', [
            'is_lifetime' => true,
            'duration_days' => null,
            'notes' => 'Partner testing',
        ]);

        // Bind a license to device, then Reset Device
        $bound = License::factory()->activated()->create(['duration_days' => 30]);
        $originalExpiry = $bound->expires_at?->toIso8601String();

        $this->actingAs($this->admin)
            ->post(route('admin.licenses.reset-device', $bound))
            ->assertSessionHas('success');

        $bound->refresh();
        $this->assertNull($bound->device_hash);
        $this->assertNull($bound->device_model);
        $this->assertNull($bound->session_token_hash);
        $this->assertSame($originalExpiry, $bound->expires_at?->toIso8601String());

        // Extend by +15 days
        $beforeExtend = $bound->expires_at->copy();
        $this->actingAs($this->admin)
            ->post(route('admin.licenses.extend', $bound), [
                'mode' => 'days',
                'extend_days' => 15,
            ])
            ->assertSessionHas('success');

        $this->assertSame(
            $beforeExtend->addDays(15)->format('Y-m-d H:i'),
            $bound->fresh()->expires_at?->format('Y-m-d H:i'),
        );

        // Upgrade to lifetime
        $this->actingAs($this->admin)
            ->post(route('admin.licenses.extend', $bound), [
                'mode' => 'lifetime',
            ])
            ->assertSessionHas('success');

        $this->assertTrue($bound->fresh()->is_lifetime);
        $this->assertNull($bound->fresh()->expires_at);

        // Revoke & re-activate
        $bound->update(['session_token_hash' => hash('sha256', 'active-session')]);
        $this->actingAs($this->admin)
            ->post(route('admin.licenses.toggle-status', $bound))
            ->assertSessionHas('success');

        $this->assertSame(License::STATUS_REVOKED, $bound->fresh()->status);
        $this->assertNull($bound->fresh()->session_token_hash);

        $this->actingAs($this->admin)
            ->post(route('admin.licenses.toggle-status', $bound))
            ->assertSessionHas('success');

        $this->assertSame(License::STATUS_ACTIVE, $bound->fresh()->status);
    }

    public function test_admin_can_view_order_detail_and_resend_email_for_paid_orders(): void
    {
        Mail::fake();

        $package = Package::factory()->create(['price_idr' => 49000]);
        $license = License::factory()->create(['license_key' => 'ARCM-MAIL-2345-6789']);
        $paidOrder = Order::factory()->paid($license)->create([
            'package_id' => $package->id,
            'order_code' => 'ARCM-20261214-ORD001',
            'buyer_email' => 'buyer@example.com',
            'email_error' => 'Previous temporary SMTP error',
            'raw_webhook_payload' => ['transaction_status' => 'settlement', 'payment_type' => 'qris'],
        ]);
        $pendingOrder = Order::factory()->create([
            'package_id' => $package->id,
            'status' => Order::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/orders?status=paid&search=ORD001')
            ->assertOk()
            ->assertSee('ARCM-20261214-ORD001');

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $paidOrder))
            ->assertOk()
            ->assertSee('ARCM-MAIL-2345-6789')
            ->assertSee('settlement');

        $this->actingAs($this->admin)
            ->post(route('admin.orders.resend-email', $paidOrder))
            ->assertSessionHas('success');

        Mail::assertSent(OrderFulfilledMail::class, function (OrderFulfilledMail $mail): bool {
            return $mail->hasTo('buyer@example.com');
        });

        $paidOrder->refresh();
        $this->assertNotNull($paidOrder->email_sent_at);
        $this->assertNull($paidOrder->email_error);

        // Pending order cannot resend email
        $this->actingAs($this->admin)
            ->post(route('admin.orders.resend-email', $pendingOrder))
            ->assertSessionHas('error');
    }

    public function test_admin_can_delete_orders_of_any_status_and_linked_license_is_deleted_too(): void
    {
        $package = Package::factory()->create(['price_idr' => 119000]);
        $paidLicense = License::factory()->activated()->create(['license_key' => 'ARCM-DEL1-2345-6789']);
        $paidOrder = Order::factory()->paid($paidLicense)->create(['package_id' => $package->id]);
        $failedOrder = Order::factory()->failed()->create(['package_id' => $package->id]);

        // Guest cannot delete orders
        $this->delete(route('admin.orders.destroy', $failedOrder))
            ->assertRedirect(route('admin.login'));
        $this->assertDatabaseHas('orders', ['id' => $failedOrder->id]);

        // Admin deletes failed order without license
        $this->actingAs($this->admin)
            ->delete(route('admin.orders.destroy', $failedOrder))
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('orders', ['id' => $failedOrder->id]);

        // Admin deletes paid order -> BOTH order and linked license are removed
        $this->actingAs($this->admin)
            ->delete(route('admin.orders.destroy', $paidOrder))
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('orders', ['id' => $paidOrder->id]);
        $this->assertDatabaseMissing('licenses', ['id' => $paidLicense->id]);
    }

    public function test_admin_can_crud_packages_and_cannot_delete_package_with_orders(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/packages', [
                'name' => 'Akses 60 Hari',
                'slug' => 'akses-60-hari',
                'is_lifetime' => '0',
                'duration_days' => 60,
                'price_idr' => 89000,
                'badge_text' => 'Hemat',
                'features_text' => "Fitur Analisis Stockfish\nDukungan Offline 48 Jam",
                'sort_order' => 4,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');

        $package = Package::query()->where('slug', 'akses-60-hari')->firstOrFail();
        $this->assertSame(89000, $package->price_idr);
        $this->assertSame(['Fitur Analisis Stockfish', 'Dukungan Offline 48 Jam'], $package->features_json);

        // Update package
        $this->actingAs($this->admin)
            ->put(route('admin.packages.update', $package), [
                'name' => 'Akses 60 Hari Promo',
                'slug' => 'akses-60-hari',
                'is_lifetime' => '0',
                'duration_days' => 60,
                'price_idr' => 79000,
                'badge_text' => 'Promo',
                'features_text' => "Fitur Analisis Stockfish\nReset Device Gratis",
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.packages.index'));

        $this->assertSame(79000, $package->fresh()->price_idr);

        // Toggle active
        $this->actingAs($this->admin)
            ->post(route('admin.packages.toggle-active', $package))
            ->assertSessionHas('success');
        $this->assertFalse($package->fresh()->is_active);

        // Attach an order -> deletion must be blocked gracefully
        Order::factory()->create(['package_id' => $package->id]);
        $this->actingAs($this->admin)
            ->delete(route('admin.packages.destroy', $package))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('packages', ['id' => $package->id]);

        // Package without orders can be deleted
        $unused = Package::factory()->create();
        $this->actingAs($this->admin)
            ->delete(route('admin.packages.destroy', $unused))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('packages', ['id' => $unused->id]);
    }

    public function test_admin_can_upload_apk_release_switch_latest_and_delete_release(): void
    {
        Storage::fake('releases');
        config()->set('arcmove.releases_disk', 'releases');
        config()->set('arcmove.releases_dir', 'releases');

        $oldRelease = AppRelease::factory()->latest()->create([
            'version_code' => 2,
            'version_name' => '2.0.0',
            'file_path' => 'releases/ArcMove-v2.0.0-c2.apk',
        ]);
        Storage::disk('releases')->put($oldRelease->file_path, 'old-apk-bytes');

        // Reject non-apk extension
        $badFile = UploadedFile::fake()->create('malware.exe', 100);
        $this->actingAs($this->admin)
            ->post('/admin/releases', [
                'version_code' => 3,
                'version_name' => '2.1.0',
                'apk_file' => $badFile,
                'set_as_latest' => '1',
            ])
            ->assertSessionHasErrors('apk_file');

        // Upload valid .apk
        $apkContent = 'arcmove-android-apk-binary-v2-1-0';
        $apkFile = UploadedFile::fake()->createWithContent('ArcMove-v2.1.0.apk', $apkContent);

        $this->actingAs($this->admin)
            ->post('/admin/releases', [
                'version_code' => 3,
                'version_name' => '2.1.0',
                'apk_file' => $apkFile,
                'release_notes' => 'Optimasi Stockfish ARM64',
                'set_as_latest' => '1',
            ])
            ->assertRedirect(route('admin.releases.index'))
            ->assertSessionHas('success');

        $newRelease = AppRelease::query()->where('version_code', 3)->firstOrFail();
        $this->assertTrue($newRelease->is_latest);
        $this->assertFalse($oldRelease->fresh()->is_latest);
        $this->assertSame(strlen($apkContent), $newRelease->file_size_bytes);
        $this->assertSame(hash('sha256', $apkContent), $newRelease->sha256_checksum);
        Storage::disk('releases')->assertExists($newRelease->file_path);

        // Delete latest release -> removes file & promotes old release back to latest
        $this->actingAs($this->admin)
            ->delete(route('admin.releases.destroy', $newRelease))
            ->assertRedirect(route('admin.releases.index'))
            ->assertSessionHas('success');

        Storage::disk('releases')->assertMissing($newRelease->file_path);
        $this->assertTrue($oldRelease->fresh()->is_latest);
    }

    public function test_admin_can_upload_and_delete_usage_guide_pdf(): void
    {
        Storage::fake('releases');
        config()->set('arcmove.releases_disk', 'releases');
        config()->set('arcmove.guide_pdf_path', 'releases/Panduan-Penggunaan-ArcMove.pdf');

        // Reject non-PDF upload
        $badFile = UploadedFile::fake()->create('panduan.txt', 10, 'text/plain');
        $this->actingAs($this->admin)
            ->post(route('admin.releases.guide.store'), [
                'guide_pdf' => $badFile,
            ])
            ->assertSessionHasErrors('guide_pdf');

        // Upload valid PDF
        $pdfFile = UploadedFile::fake()->create('Panduan-ArcMove.pdf', 120, 'application/pdf');
        $this->actingAs($this->admin)
            ->post(route('admin.releases.guide.store'), [
                'guide_pdf' => $pdfFile,
            ])
            ->assertRedirect(route('admin.releases.index'))
            ->assertSessionHas('success');

        Storage::disk('releases')->assertExists('releases/Panduan-Penggunaan-ArcMove.pdf');

        $this->actingAs($this->admin)
            ->get(route('admin.releases.index'))
            ->assertOk()
            ->assertSee('Perbarui Panduan PDF');

        // Delete guide PDF
        $this->actingAs($this->admin)
            ->delete(route('admin.releases.guide.destroy'))
            ->assertRedirect(route('admin.releases.index'))
            ->assertSessionHas('success');

        Storage::disk('releases')->assertMissing('releases/Panduan-Penggunaan-ArcMove.pdf');
    }

    public function test_admin_can_update_global_app_configs(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Konfigurasi Global');

        $this->actingAs($this->admin)
            ->put('/admin/settings', [
                'min_app_version_code' => 5,
                'maintenance_mode' => '1',
                'announcement_text' => 'Pembaruan server sedang berlangsung.',
                'support_email' => 'help@arcmove.web.id',
                'support_whatsapp' => '628555666777',
            ])
            ->assertSessionHas('success');

        $config = AppConfig::current()->fresh();
        $this->assertSame(5, $config->min_app_version_code);
        $this->assertTrue($config->maintenance_mode);
        $this->assertSame('Pembaruan server sedang berlangsung.', $config->announcement_text);
        $this->assertSame('help@arcmove.web.id', $config->support_email);
        $this->assertSame('628555666777', $config->support_whatsapp);
    }
}
