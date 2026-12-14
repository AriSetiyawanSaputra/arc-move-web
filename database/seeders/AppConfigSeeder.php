<?php

namespace Database\Seeders;

use App\Models\AppConfig;
use Illuminate\Database\Seeder;

class AppConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        AppConfig::query()->firstOrCreate(
            ['id' => 1],
            [
                'min_app_version_code' => 2,
                'maintenance_mode' => false,
                'announcement_text' => '',
                'support_email' => (string) config('arcmove.support_email', 'support@arcmove.web.id'),
                'support_whatsapp' => (string) config('arcmove.support_whatsapp', '6281234567890'),
            ],
        );
    }
}
