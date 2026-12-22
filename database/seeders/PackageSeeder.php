<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $packages = [
            [
                'slug' => 'akses-30-hari',
                'name' => 'Akses 30 Hari',
                'duration_days' => 30,
                'is_lifetime' => false,
                'price_idr' => 49000,
                'badge_text' => null,
                'features_json' => [
                    'Akses penuh Mode 1 (Otomatis) & Mode 2 (Manual 1-Ketuk)',
                    '3 panah rekomendasi langkah terbaik beserta persentase akurasi',
                    'Langsung pakai di HP Android tanpa root & offline hingga 48 jam',
                    'Masa aktif 30 hari dihitung sejak aktivasi pertama di perangkat',
                    '1 License Key berlaku untuk 1 Android + 1 Windows (dukungan Reset Device)',
                    'Panduan & Aturan lengkap penggunaan ArcMove',
                ],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'akses-90-hari',
                'name' => 'Akses 90 Hari',
                'duration_days' => 90,
                'is_lifetime' => false,
                'price_idr' => 119000,
                'badge_text' => 'Paling Populer',
                'features_json' => [
                    'Akses penuh Mode 1 (Otomatis) & Mode 2 (Manual 1-Ketuk)',
                    '3 panah rekomendasi langkah terbaik beserta persentase akurasi',
                    'Langsung pakai di HP Android tanpa root & offline hingga 48 jam',
                    'Masa aktif 90 hari lebih hemat, dihitung sejak aktivasi pertama',
                    '1 License Key berlaku untuk 1 Android + 1 Windows & gratis pembaruan aplikasi',
                    'Panduan & Aturan lengkap penggunaan ArcMove',
                ],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'akses-lifetime',
                'name' => 'Akses Lifetime',
                'duration_days' => null,
                'is_lifetime' => true,
                'price_idr' => 249000,
                'badge_text' => 'Sekali Bayar',
                'features_json' => [
                    'Akses penuh seumur hidup tanpa biaya perpanjangan bulanan',
                    'Mode 1 (Otomatis) & Mode 2 (Manual 1-Ketuk) dengan 3 panah & persentase akurasi',
                    'Langsung pakai di HP Android tanpa root & offline hingga 48 jam',
                    'Gratis seluruh pembaruan rilis aplikasi ArcMove v2.x',
                    '1 License Key berlaku untuk 1 Android + 1 Windows dengan prioritas Reset Device',
                    'Panduan & Aturan lengkap penggunaan ArcMove',
                ],
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($packages as $package) {
            Package::query()->updateOrCreate(
                ['slug' => $package['slug']],
                $package,
            );
        }
    }
}
