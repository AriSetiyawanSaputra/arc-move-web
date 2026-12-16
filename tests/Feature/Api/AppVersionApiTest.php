<?php

namespace Tests\Feature\Api;

use App\Models\AppConfig;
use App\Models\AppRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppVersionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_latest_active_release_in_expected_json_format(): void
    {
        config()->set('app.url', 'https://arcmove.web.id');

        AppConfig::current()->update([
            'min_app_version_code' => 200,
        ]);

        AppRelease::factory()->create([
            'version_code' => 200,
            'version_name' => '2.0.0',
            'release_notes' => 'Rilis awal.',
            'is_latest' => false,
        ]);

        AppRelease::factory()->latest()->create([
            'version_code' => 201,
            'version_name' => '2.0.1',
            'release_notes' => 'Ringkasan pembaruan dari data rilis terbaru.',
        ]);

        $response = $this->getJson('/api/app/version');

        $response->assertOk()
            ->assertExactJson([
                'version_code' => 201,
                'version_name' => '2.0.1',
                'is_mandatory' => false,
                'changelog' => 'Ringkasan pembaruan dari data rilis terbaru.',
                'download_url' => 'https://arcmove.web.id',
            ]);
    }

    public function test_marks_update_as_mandatory_when_min_app_version_meets_latest_release(): void
    {
        config()->set('app.url', 'https://arcmove.web.id');

        AppConfig::current()->update([
            'min_app_version_code' => 202,
        ]);

        AppRelease::factory()->latest()->create([
            'version_code' => 202,
            'version_name' => '2.0.2',
            'release_notes' => null,
        ]);

        $this->getJson('/api/app/version')
            ->assertOk()
            ->assertExactJson([
                'version_code' => 202,
                'version_name' => '2.0.2',
                'is_mandatory' => true,
                'changelog' => '',
                'download_url' => 'https://arcmove.web.id',
            ]);
    }

    public function test_returns_not_found_when_no_active_release_exists(): void
    {
        AppRelease::factory()->create([
            'version_code' => 200,
            'version_name' => '2.0.0',
            'is_latest' => false,
        ]);

        $this->getJson('/api/app/version')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }
}
