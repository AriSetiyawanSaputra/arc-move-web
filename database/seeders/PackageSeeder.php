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
                    'Akses penuh analisis papan catur berbasis engine Stockfish lokal ARM64',
                    'Pelatih evaluasi langkah & rekomendasi taktik tanpa root',
                    'Masa aktif 30 hari dihitung sejak aktivasi pertama di perangkat',
                    'Dukungan mode offline hingga 48 jam (kriptografi Ed25519)',
                    'Lisensi resmi 1 perangkat Android dengan dukungan Reset Device',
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
                    'Akses penuh analisis papan catur berbasis engine Stockfish lokal ARM64',
                    'Pelatih evaluasi langkah & rekomendasi taktik tanpa root',
                    'Masa aktif 90 hari lebih hemat, dihitung sejak aktivasi pertama',
                    'Dukungan mode offline hingga 48 jam & pembaruan APK berkala',
                    'Lisensi resmi 1 perangkat Android dengan dukungan Reset Device',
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
                    'Engine analisis papan catur Stockfish lokal ARM64 tanpa root',
                    'Pelatih evaluasi langkah & dukungan mode offline hingga 48 jam',
                    'Gratis unduh seluruh pembaruan rilis APK ArcMove v2.x',
                    'Lisensi resmi 1 perangkat Android dengan prioritas Reset Device',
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
