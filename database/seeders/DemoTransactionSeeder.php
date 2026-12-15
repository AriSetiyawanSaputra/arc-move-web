<?php

namespace Database\Seeders;

use App\Models\License;
use App\Models\Order;
use App\Models\Package;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoTransactionSeeder extends Seeder
{
    /**
     * Isi 10 data dummy transaksi & lisensi lintas status untuk pratinjau lokal Panel Admin.
     * Seeder ini tidak didaftarkan di DatabaseSeeder agar produksi tetap bersih.
     */
    public function run(): void
    {
        $pkg30 = Package::query()->where('slug', 'akses-30-hari')->firstOrFail();
        $pkg90 = Package::query()->where('slug', 'akses-90-hari')->firstOrFail();
        $pkgLife = Package::query()->where('slug', 'akses-lifetime')->firstOrFail();

        $now = now();

        // 1. PAID - 30 Hari - Aktif & terikat HP (bulan ini)
        $lic1 = License::query()->updateOrCreate(
            ['license_key' => 'ARCM-DM30-A1B2-C3D4'],
            [
                'status' => License::STATUS_ACTIVE,
                'duration_days' => 30,
                'is_lifetime' => false,
                'activated_at' => $now->copy()->subDays(2),
                'expires_at' => $now->copy()->addDays(28),
                'device_hash' => hash('sha256', 'demo-device-samsung-a55'),
                'device_model' => 'Samsung Galaxy A55 5G',
                'session_token_hash' => hash('sha256', 'demo-session-1'),
                'last_verified_at' => $now->copy()->subHours(3),
                'notes' => 'Dummy Order DM0001',
            ],
        );

        Order::query()->updateOrCreate(
            ['order_code' => 'ARCM-20261215-DM0001'],
            [
                'access_token' => (string) Str::uuid(),
                'package_id' => $pkg30->id,
                'license_id' => $lic1->id,
                'buyer_name' => 'Rizky Pratama',
                'buyer_email' => 'rizky.pratama@example.com',
                'buyer_whatsapp' => '6281234500001',
                'amount_idr' => $pkg30->price_idr,
                'status' => Order::STATUS_PAID,
                'payment_type' => 'qris',
                'midtrans_transaction_id' => 'demo-tx-0001',
                'midtrans_snap_token' => 'demo-snap-0001',
                'raw_webhook_payload' => [
                    'order_id' => 'ARCM-20261215-DM0001',
                    'transaction_status' => 'settlement',
                    'payment_type' => 'qris',
                    'gross_amount' => number_format($pkg30->price_idr, 2, '.', ''),
                ],
                'paid_at' => $now->copy()->subDays(2),
                'email_sent_at' => $now->copy()->subDays(2),
                'email_error' => null,
            ],
        );

        // 2. PAID - 90 Hari - Aktif & terikat HP (bulan ini)
        $lic2 = License::query()->updateOrCreate(
            ['license_key' => 'ARCM-DM90-E5F6-G7H8'],
            [
                'status' => License::STATUS_ACTIVE,
                'duration_days' => 90,
                'is_lifetime' => false,
                'activated_at' => $now->copy()->subDays(1),
                'expires_at' => $now->copy()->addDays(89),
                'device_hash' => hash('sha256', 'demo-device-redmi-note-13'),
                'device_model' => 'Xiaomi Redmi Note 13 Pro',
                'session_token_hash' => hash('sha256', 'demo-session-2'),
                'last_verified_at' => $now->copy()->subHours(1),
                'notes' => 'Dummy Order DM0002',
            ],
        );

        Order::query()->updateOrCreate(
            ['order_code' => 'ARCM-20261215-DM0002'],
            [
                'access_token' => (string) Str::uuid(),
                'package_id' => $pkg90->id,
                'license_id' => $lic2->id,
                'buyer_name' => 'Dimas Saputra',
                'buyer_email' => 'dimas.saputra@example.com',
                'buyer_whatsapp' => '6281234500002',
                'amount_idr' => $pkg90->price_idr,
                'status' => Order::STATUS_PAID,
                'payment_type' => 'gopay',
                'midtrans_transaction_id' => 'demo-tx-0002',
                'midtrans_snap_token' => 'demo-snap-0002',
                'raw_webhook_payload' => [
                    'order_id' => 'ARCM-20261215-DM0002',
                    'transaction_status' => 'settlement',
                    'payment_type' => 'gopay',
                    'gross_amount' => number_format($pkg90->price_idr, 2, '.', ''),
                ],
                'paid_at' => $now->copy()->subDays(1),
                'email_sent_at' => $now->copy()->subDays(1),
                'email_error' => null,
            ],
        );

        // 3. PAID - Lifetime - Aktif & terikat HP (bulan ini)
        $lic3 = License::query()->updateOrCreate(
            ['license_key' => 'ARCM-DMLF-J2K3-L4M5'],
            [
                'status' => License::STATUS_ACTIVE,
                'duration_days' => null,
                'is_lifetime' => true,
                'activated_at' => $now->copy()->subHours(8),
                'expires_at' => null,
                'device_hash' => hash('sha256', 'demo-device-tecno-kl7'),
                'device_model' => 'TECNO KL7',
                'session_token_hash' => hash('sha256', 'demo-session-3'),
                'last_verified_at' => $now->copy()->subMinutes(20),
                'notes' => 'Dummy Order DM0003',
            ],
        );

        Order::query()->updateOrCreate(
            ['order_code' => 'ARCM-20261215-DM0003'],
            [
                'access_token' => (string) Str::uuid(),
                'package_id' => $pkgLife->id,
                'license_id' => $lic3->id,
                'buyer_name' => 'Fajar Nugroho',
                'buyer_email' => 'fajar.nugroho@example.com',
                'buyer_whatsapp' => '6281234500003',
                'amount_idr' => $pkgLife->price_idr,
                'status' => Order::STATUS_PAID,
                'payment_type' => 'bank_transfer',
                'midtrans_transaction_id' => 'demo-tx-0003',
                'midtrans_snap_token' => 'demo-snap-0003',
                'raw_webhook_payload' => [
                    'order_id' => 'ARCM-20261215-DM0003',
                    'transaction_status' => 'settlement',
                    'payment_type' => 'bank_transfer',
                    'gross_amount' => number_format($pkgLife->price_idr, 2, '.', ''),
                ],
                'paid_at' => $now->copy()->subHours(9),
                'email_sent_at' => $now->copy()->subHours(9),
                'email_error' => null,
            ],
        );

        // 4. PAID - 90 Hari - Belum aktivasi di HP + contoh SMTP error (bisa tes Kirim Ulang Email)
        $lic4 = License::query()->updateOrCreate(
            ['license_key' => 'ARCM-DM90-N6P7-Q8R9'],
            [
                'status' => License::STATUS_ACTIVE,
                'duration_days' => 90,
                'is_lifetime' => false,
                'activated_at' => null,
                'expires_at' => null,
                'device_hash' => null,
                'device_model' => null,
                'session_token_hash' => null,
                'last_verified_at' => null,
                'notes' => 'Dummy Order DM0004 (belum aktivasi)',
            ],
        );

        Order::query()->updateOrCreate(
            ['order_code' => 'ARCM-20261215-DM0004'],
            [
                'access_token' => (string) Str::uuid(),
                'package_id' => $pkg90->id,
                'license_id' => $lic4->id,
                'buyer_name' => 'Aulia Rahman',
                'buyer_email' => 'aulia.rahman@example.com',
                'buyer_whatsapp' => '6281234500004',
                'amount_idr' => $pkg90->price_idr,
                'status' => Order::STATUS_PAID,
                'payment_type' => 'dana',
                'midtrans_transaction_id' => 'demo-tx-0004',
                'midtrans_snap_token' => 'demo-snap-0004',
                'raw_webhook_payload' => [
                    'order_id' => 'ARCM-20261215-DM0004',
                    'transaction_status' => 'settlement',
                    'payment_type' => 'dana',
                    'gross_amount' => number_format($pkg90->price_idr, 2, '.', ''),
                ],
                'paid_at' => $now->copy()->subHours(4),
                'email_sent_at' => null,
                'email_error' => 'Connection to SMTP server timed out (simulasi dummy)',
            ],
        );

        // 5. PAID - 30 Hari - Transaksi bulan lalu & lisensi sudah EXPIRED
        $lic5 = License::query()->updateOrCreate(
            ['license_key' => 'ARCM-DMEX-S2T3-U4V5'],
            [
                'status' => License::STATUS_EXPIRED,
                'duration_days' => 30,
                'is_lifetime' => false,
                'activated_at' => $now->copy()->subDays(38),
                'expires_at' => $now->copy()->subDays(8),
                'device_hash' => hash('sha256', 'demo-device-oppo-reno11'),
                'device_model' => 'OPPO Reno11 5G',
                'session_token_hash' => hash('sha256', 'demo-session-5'),
                'last_verified_at' => $now->copy()->subDays(9),
                'notes' => 'Dummy Order DM0005 (expired)',
            ],
        );

        Order::query()->updateOrCreate(
            ['order_code' => 'ARCM-20261107-DM0005'],
            [
                'access_token' => (string) Str::uuid(),
                'package_id' => $pkg30->id,
                'license_id' => $lic5->id,
                'buyer_name' => 'Bagas Kurniawan',
                'buyer_email' => 'bagas.kurniawan@example.com',
                'buyer_whatsapp' => '6281234500005',
                'amount_idr' => $pkg30->price_idr,
                'status' => Order::STATUS_PAID,
                'payment_type' => 'shopeepay',
                'midtrans_transaction_id' => 'demo-tx-0005',
                'midtrans_snap_token' => 'demo-snap-0005',
                'raw_webhook_payload' => [
                    'order_id' => 'ARCM-20261107-DM0005',
                    'transaction_status' => 'settlement',
                    'payment_type' => 'shopeepay',
                    'gross_amount' => number_format($pkg30->price_idr, 2, '.', ''),
                ],
                'paid_at' => $now->copy()->subDays(38),
                'email_sent_at' => $now->copy()->subDays(38),
                'email_error' => null,
            ],
        );

        // 6. PENDING - 90 Hari (Menunggu Pembayaran QRIS)
        Order::query()->updateOrCreate(
            ['order_code' => 'ARCM-20261215-DM0006'],
            [
                'access_token' => (string) Str::uuid(),
                'package_id' => $pkg90->id,
                'license_id' => null,
                'buyer_name' => 'Nadia Putri',
                'buyer_email' => 'nadia.putri@example.com',
                'buyer_whatsapp' => '6281234500006',
                'amount_idr' => $pkg90->price_idr,
                'status' => Order::STATUS_PENDING,
                'payment_type' => 'qris',
                'midtrans_transaction_id' => 'demo-tx-0006',
                'midtrans_snap_token' => 'demo-snap-0006',
                'raw_webhook_payload' => [
                    'order_id' => 'ARCM-20261215-DM0006',
                    'transaction_status' => 'pending',
                    'payment_type' => 'qris',
                    'gross_amount' => number_format($pkg90->price_idr, 2, '.', ''),
                ],
                'paid_at' => null,
                'email_sent_at' => null,
                'email_error' => null,
            ],
        );

        // 7. PENDING - Lifetime (Menunggu Pembayaran VA)
        Order::query()->updateOrCreate(
            ['order_code' => 'ARCM-20261215-DM0007'],
            [
                'access_token' => (string) Str::uuid(),
                'package_id' => $pkgLife->id,
                'license_id' => null,
                'buyer_name' => 'Hendra Wijaya',
                'buyer_email' => 'hendra.wijaya@example.com',
                'buyer_whatsapp' => '6281234500007',
                'amount_idr' => $pkgLife->price_idr,
                'status' => Order::STATUS_PENDING,
                'payment_type' => 'bank_transfer',
                'midtrans_transaction_id' => 'demo-tx-0007',
                'midtrans_snap_token' => 'demo-snap-0007',
                'raw_webhook_payload' => [
                    'order_id' => 'ARCM-20261215-DM0007',
                    'transaction_status' => 'pending',
                    'payment_type' => 'bank_transfer',
                    'gross_amount' => number_format($pkgLife->price_idr, 2, '.', ''),
                ],
                'paid_at' => null,
                'email_sent_at' => null,
                'email_error' => null,
            ],
        );

        // 8. EXPIRED - 30 Hari (Kedaluwarsa belum dibayar)
        Order::query()->updateOrCreate(
            ['order_code' => 'ARCM-20261214-DM0008'],
            [
                'access_token' => (string) Str::uuid(),
                'package_id' => $pkg30->id,
                'license_id' => null,
                'buyer_name' => 'Yoga Mahendra',
                'buyer_email' => 'yoga.mahendra@example.com',
                'buyer_whatsapp' => '6281234500008',
                'amount_idr' => $pkg30->price_idr,
                'status' => Order::STATUS_EXPIRED,
                'payment_type' => 'qris',
                'midtrans_transaction_id' => 'demo-tx-0008',
                'midtrans_snap_token' => 'demo-snap-0008',
                'raw_webhook_payload' => [
                    'order_id' => 'ARCM-20261214-DM0008',
                    'transaction_status' => 'expire',
                    'payment_type' => 'qris',
                    'gross_amount' => number_format($pkg30->price_idr, 2, '.', ''),
                ],
                'paid_at' => null,
                'email_sent_at' => null,
                'email_error' => null,
            ],
        );

        // 9. FAILED - 90 Hari (Dibatalkan / Ditolak)
        Order::query()->updateOrCreate(
            ['order_code' => 'ARCM-20261214-DM0009'],
            [
                'access_token' => (string) Str::uuid(),
                'package_id' => $pkg90->id,
                'license_id' => null,
                'buyer_name' => 'Ilham Ramadhan',
                'buyer_email' => 'ilham.ramadhan@example.com',
                'buyer_whatsapp' => '6281234500009',
                'amount_idr' => $pkg90->price_idr,
                'status' => Order::STATUS_FAILED,
                'payment_type' => 'gopay',
                'midtrans_transaction_id' => 'demo-tx-0009',
                'midtrans_snap_token' => 'demo-snap-0009',
                'raw_webhook_payload' => [
                    'order_id' => 'ARCM-20261214-DM0009',
                    'transaction_status' => 'cancel',
                    'payment_type' => 'gopay',
                    'gross_amount' => number_format($pkg90->price_idr, 2, '.', ''),
                ],
                'paid_at' => null,
                'email_sent_at' => null,
                'email_error' => null,
            ],
        );

        // 10. REFUNDED - Lifetime - Lisensi otomatis REVOKED
        $lic10 = License::query()->updateOrCreate(
            ['license_key' => 'ARCM-DMRV-W6X7-Y8Z9'],
            [
                'status' => License::STATUS_REVOKED,
                'duration_days' => null,
                'is_lifetime' => true,
                'activated_at' => $now->copy()->subDays(5),
                'expires_at' => null,
                'device_hash' => hash('sha256', 'demo-device-vivo-v30'),
                'device_model' => 'vivo V30 5G',
                'session_token_hash' => null,
                'last_verified_at' => $now->copy()->subDays(4),
                'notes' => 'Dummy Order DM0010 (auto-revoked karena refund)',
            ],
        );

        Order::query()->updateOrCreate(
            ['order_code' => 'ARCM-20261210-DM0010'],
            [
                'access_token' => (string) Str::uuid(),
                'package_id' => $pkgLife->id,
                'license_id' => $lic10->id,
                'buyer_name' => 'Siti Nurhaliza',
                'buyer_email' => 'siti.nurhaliza@example.com',
                'buyer_whatsapp' => '6281234500010',
                'amount_idr' => $pkgLife->price_idr,
                'status' => Order::STATUS_REFUNDED,
                'payment_type' => 'qris',
                'midtrans_transaction_id' => 'demo-tx-0010',
                'midtrans_snap_token' => 'demo-snap-0010',
                'raw_webhook_payload' => [
                    'order_id' => 'ARCM-20261210-DM0010',
                    'transaction_status' => 'refund',
                    'payment_type' => 'qris',
                    'gross_amount' => number_format($pkgLife->price_idr, 2, '.', ''),
                ],
                'paid_at' => $now->copy()->subDays(5),
                'email_sent_at' => $now->copy()->subDays(5),
                'email_error' => null,
            ],
        );
    }
}
