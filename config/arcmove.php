<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kriptografi Ed25519 (Offline License Verification)
    |--------------------------------------------------------------------------
    |
    | Kunci dihasilkan melalui `php artisan arcmove:generate-keys`:
    | - Private key: raw 64-byte Base64 (hanya disimpan di .env server).
    | - Public key : raw 32-byte Base64 (dibagikan ke build Android).
    |
    */

    'ed25519_private_key' => env('ARCMOVE_ED25519_PRIVATE_KEY'),
    'ed25519_public_key' => env('ARCMOVE_ED25519_PUBLIC_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Kebijakan Lisensi & Masa Tenggang Offline
    |--------------------------------------------------------------------------
    */

    'offline_grace_hours' => (int) env('ARCMOVE_OFFLINE_GRACE_HOURS', 48),
    'license_prefix' => env('ARCMOVE_LICENSE_PREFIX', 'ARCM'),

    /*
    |--------------------------------------------------------------------------
    | Kontak Dukungan Resmi (Default Seeder & Fallback)
    |--------------------------------------------------------------------------
    */

    'support_email' => env('ARCMOVE_SUPPORT_EMAIL', 'support@arcmove.web.id'),
    'support_whatsapp' => env('ARCMOVE_SUPPORT_WHATSAPP', '6281234567890'),

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan Privat Rilis APK
    |--------------------------------------------------------------------------
    |
    | File .apk disimpan pada disk privat `storage/app/releases/` dan tidak
    | pernah diekspos ke direktori public/.
    |
    */

    'releases_disk' => env('ARCMOVE_RELEASES_DISK', 'releases'),
    'releases_dir' => env('ARCMOVE_RELEASES_DIR', 'releases'),
    'guide_pdf_path' => env('ARCMOVE_GUIDE_PDF_PATH', 'releases/Panduan-Penggunaan-ArcMove.pdf'),

    /*
    |--------------------------------------------------------------------------
    | Kredensial Seeder Admin Awal
    |--------------------------------------------------------------------------
    */

    'admin_name' => env('ARCMOVE_ADMIN_NAME', 'Administrator ArcMove'),
    'admin_email' => env('ARCMOVE_ADMIN_EMAIL', 'admin@arcmove.web.id'),
    'admin_password' => env('ARCMOVE_ADMIN_PASSWORD', 'ArcMoveAdmin#2026!'),

];
