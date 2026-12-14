<?php

namespace Tests\Feature;

use App\Models\AppConfig;
use App\Models\AppRelease;
use App\Models\License;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_idempotent_and_creates_expected_records(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('packages', 3);
        $this->assertDatabaseCount('app_configs', 1);

        $packages = Package::active()->ordered()->get();
        $this->assertSame(
            ['akses-30-hari', 'akses-90-hari', 'akses-lifetime'],
            $packages->pluck('slug')->all(),
        );

        $this->assertSame(49000, $packages[0]->price_idr);
        $this->assertSame(30, $packages[0]->duration_days);
        $this->assertFalse($packages[0]->is_lifetime);

        $this->assertSame(119000, $packages[1]->price_idr);
        $this->assertSame(90, $packages[1]->duration_days);
        $this->assertSame('Paling Populer', $packages[1]->badge_text);

        $this->assertSame(249000, $packages[2]->price_idr);
        $this->assertNull($packages[2]->duration_days);
        $this->assertTrue($packages[2]->is_lifetime);
        $this->assertSame('Sekali Bayar', $packages[2]->badge_text);
        $this->assertIsArray($packages[2]->features_json);
        $this->assertNotEmpty($packages[2]->features_json);

        $config = AppConfig::current();
        $this->assertSame(1, $config->id);
        $this->assertSame(2, $config->min_app_version_code);
        $this->assertFalse($config->maintenance_mode);
        $this->assertSame('', $config->announcement_text);
        $this->assertSame(config('arcmove.support_email'), $config->support_email);
        $this->assertSame(config('arcmove.support_whatsapp'), $config->support_whatsapp);

        $admin = User::query()->where('email', config('arcmove.admin_email'))->first();
        $this->assertNotNull($admin);
    }

    public function test_model_relationships_casts_helpers_and_hidden_attributes_work(): void
    {
        $package = Package::factory()->create(['price_idr' => 119000]);
        $license = License::factory()->activated()->create();
        $order = Order::factory()->paid($license)->create([
            'package_id' => $package->id,
            'amount_idr' => $package->price_idr,
            'raw_webhook_payload' => ['transaction_status' => 'settlement'],
        ]);

        $this->assertTrue($order->package->is($package));
        $this->assertTrue($order->license->is($license));
        $this->assertTrue($license->order->is($order));
        $this->assertCount(1, $package->orders);
        $this->assertSame(['transaction_status' => 'settlement'], $order->fresh()->raw_webhook_payload);

        $this->assertArrayNotHasKey('session_token_hash', $license->toArray());
        $this->assertTrue($license->isActive());
        $this->assertFalse($license->isExpired());
        $this->assertTrue($license->isBoundToDevice());

        $expiredLicense = License::factory()->expired()->create();
        $this->assertTrue($expiredLicense->isExpired());
        $this->assertFalse($expiredLicense->isActive());

        $revokedLicense = License::factory()->revoked()->create();
        $this->assertTrue($revokedLicense->isRevoked());
        $this->assertFalse($revokedLicense->isActive());

        $lifetimeLicense = License::factory()->lifetime()->activated()->create();
        $this->assertTrue($lifetimeLicense->isActive());
        $this->assertFalse($lifetimeLicense->isExpired());
        $this->assertNull($lifetimeLicense->expires_at);
    }

    public function test_app_release_latest_release_helper_returns_active_latest_version(): void
    {
        AppRelease::factory()->create(['version_code' => 2, 'version_name' => '2.0.0', 'is_latest' => false]);
        $latest = AppRelease::factory()->latest()->create(['version_code' => 3, 'version_name' => '2.0.1']);

        $resolved = AppRelease::latestRelease();
        $this->assertNotNull($resolved);
        $this->assertTrue($resolved->is($latest));
    }

    public function test_orders_enforce_unique_license_id_and_restrict_package_deletion(): void
    {
        $package = Package::factory()->create();
        $license = License::factory()->create();

        Order::factory()->paid($license)->create(['package_id' => $package->id]);

        try {
            Order::factory()->paid($license)->create(['package_id' => $package->id]);
            $this->fail('Duplicate orders.license_id seharusnya ditolak oleh constraint UNIQUE.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        try {
            $package->delete();
            $this->fail('Menghapus package yang masih memiliki order seharusnya ditolak oleh ON DELETE RESTRICT.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }
}
