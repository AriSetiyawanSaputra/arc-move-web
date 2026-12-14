# TASKS.md — Roadmap Pembangunan ArcMove Web (`arcmove.web.id`)

Aturan kerja wajib:
1. Kerjakan secara berurutan per fase (Fase 1 → Fase 4).
2. Setiap fase wajib lolos `php artisan test` + `npm run build` + pengecekan manual di browser lokal sebelum di-commit ke Git.

---

## Fase 1: Fondasi Database, Ed25519, & API Lisensi Android
- [x] Setup proyek Laravel + Tailwind CSS + Alpine.js (Vite) dan konfigurasi `config/arcmove.php` + `config/midtrans.php` + `.env.example`.
- [x] Buat seluruh migration sesuai `ERD.md`: `packages`, `licenses`, `orders`, `app_releases`, `app_configs`.
- [x] Buat Model Eloquent + relasi + cast + `DatabaseSeeder` (Admin awal, 3 paket contoh: `30 Hari`, `90 Hari`, `Lifetime`, dan default `app_configs`).
- [x] Buat perintah Artisan `php artisan arcmove:generate-keys` (menghasilkan pasangan kunci Ed25519 raw Base64 via PHP Sodium).
- [x] Implementasikan `Ed25519SignerService` & `LicenseService`.
- [x] Implementasikan API Android (`POST /api/v1/license/activate` dan `POST /api/v1/license/verify`) beserta middleware validasi `User-Agent: ArcMoveAndroid/2.0` dan rate limiter.
- [x] Feature & Unit Test: generate key, aktivasi, lock 1 perangkat (`device_mismatch`), verifikasi Bearer token, validasi signature Ed25519 (`sodium_crypto_sign_verify_detached`), status revoked/expired, dan output `app_config`.
- [ ] **Verification Gate & Commit:** `php artisan test && npm run build` -> `git commit -m "feat(phase-1): fondasi skema database, ed25519, dan api lisensi android"`

### 1.1 Inisialisasi Proyek & Konfigurasi
- [x] Buat/siapkan proyek Laravel dengan **Blade + Tailwind CSS + Alpine.js** (Vite).
- [x] Buat file konfigurasi `config/arcmove.php` dan `config/midtrans.php` untuk membaca variabel `.env`:
  - `ARCMOVE_ED25519_PRIVATE_KEY`, `ARCMOVE_ED25519_PUBLIC_KEY`
  - `MIDTRANS_IS_PRODUCTION`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_SNAP_URL`
  - `MAIL_*` (SMTP cPanel)
- [x] Perbarui `.env.example` dengan seluruh variabel di atas.

### 1.2 Migrasi Database, Model & Seeder (Sesuai `ERD.md`)
- [x] Buat migrasi untuk 6 tabel inti: `users`, `packages`, `licenses`, `orders`, `app_releases`, dan `app_configs` lengkap dengan indeks dan *foreign key constraint* (`ON DELETE RESTRICT` pada `orders.package_id`, `UNIQUE` pada `orders.license_id`).
- [x] Buat Eloquent Model (`Package`, `License`, `Order`, `AppRelease`, `AppConfig`) beserta relasi, *casts* (`features_json`, `raw_webhook_payload`, `is_lifetime`, `is_active`, `maintenance_mode`, timestamps), dan *helper scope*.
- [x] Buat `DatabaseSeeder`:
  - 1 akun admin default (`users`).
  - 3 paket awal (`Akses 30 Hari` Rp 49.000, `Akses 90 Hari` Rp 119.000, `Akses Lifetime` Rp 249.000).
  - 1 baris singleton `app_configs` (`id = 1`, `min_app_version_code = 2`, `support_email`, `support_whatsapp`).

### 1.3 Utilitas Kriptografi & Generator Lisensi
- [x] Buat command Artisan `php artisan arcmove:generate-keys` berbasis `ext-sodium` untuk menghasilkan `ARCMOVE_ED25519_PRIVATE_KEY` (64-byte raw Base64) dan `ARCMOVE_ED25519_PUBLIC_KEY` (32-byte raw Base64).
- [x] Buat `LicenseKeyGeneratorService` untuk menghasilkan key unik berformat `ARCM-XXXX-XXXX-XXXX` (tanpa karakter ambigu `0/O/1/I`).
- [x] Buat `Ed25519LicenseSigner` untuk menandatangani `signed_offline_payload` (masa tenggang 48 jam, tidak melebihi `expires_at`).

### 1.4 Gate Verifikasi & Commit Fase 1
- [x] Jalankan `php artisan migrate:fresh --seed` tanpa error.
- [x] Jalankan unit test untuk `LicenseKeyGeneratorService` dan `Ed25519LicenseSigner` (memverifikasi signature dengan `sodium_crypto_sign_verify_detached`).
- [ ] **Git Commit:** `git commit -m "feat(phase-1): setup fondasi laravel, skema database, seeder, dan utilitas ed25519"`

---

## Fase 2: Storefront Publik, Checkout Midtrans Snap, & Webhook Otomatis
- [x] Bangun layout publik Blade + Tailwind + Alpine.js (Navbar, Footer dinamis dengan Email & WhatsApp dari `app_configs`, dan 3 halaman legal Midtrans: `/syarat-ketentuan`, `/kebijakan-privasi`, `/kebijakan-refund`).
- [x] Bangun Landing Page (`/`) dengan Hero, penjelasan Mode 1 & Mode 2, kartu paket dinamis (`packages`), alur 3 langkah, dan FAQ interaktif (copywriting patuh Midtrans Production).
- [x] Bangun alur Checkout (`/checkout`) + `MidtransService` untuk membuat `orders` dan meminta `snap_token` ke Midtrans API (mendukung Sandbox & Production via `.env`).
- [x] Implementasikan `POST /api/webhooks/midtrans`: validasi SHA-512 `signature_key`, `DB::transaction` + `lockForUpdate()`, idempotensi, penerbitan License Key otomatis, penanganan `refund`/`chargeback` -> auto-revoke, dan pengiriman `OrderPaidMail` (via SMTP cPanel dalam blok `try-catch`).
- [x] Bangun halaman status pesanan real-time (`/order/{access_token}` + polling `/order/{access_token}/status`), download APK terproteksi (`/order/{access_token}/download`), dan halaman `/cek-pesanan` (dengan rate limiter).
- [x] Buat template email Blade responsif (`OrderPaidMail`) berisi ringkasan pesanan, License Key, tombol buka halaman pesanan & download APK, serta panduan singkat aktivasi.
- [x] Feature Test lengkap: pembuatan order, simulasi webhook valid (`settlement` menerbitkan tepat 1 key; webhook duplikat tidak menerbitkan key ganda; `signature_key` palsu ditolak 403; `refund` otomatis me-revoke lisensi), proteksi download APK (pending -> 403, paid -> 200), dan Cek Pesanan.
- [ ] **Verification Gate & Commit:** `php artisan test && npm run build` -> `git commit -m "feat(phase-2): storefront arcmove, checkout midtrans snap, webhook idempoten, dan email key"`

---

## Fase 3: Panel Admin Operasional & Manajemen Rilis APK
- [x] Bangun autentikasi admin (`/admin/login`, `/admin/logout`, middleware auth, tanpa registrasi publik) dan layout Dashboard Admin responsif (sidebar desktop + mobile drawer Alpine.js).
- [x] Bangun halaman **Dashboard (`/admin`)**: statistik pendapatan IDR, jumlah order lunas, lisensi aktif, perangkat terikat, dan tabel transaksi terbaru.
- [x] Bangun **Manajemen Lisensi (`/admin/licenses`)**: pencarian, filter status, buat lisensi manual (30 Hari / 90 Hari / Lifetime / kustom), aksi **Reset Device**, **Perpanjang**, dan **Revoke / Aktifkan**.
- [x] Bangun **Manajemen Pesanan (`/admin/orders`)**: daftar transaksi Midtrans, detail webhook payload, tautan ke lisensi, dan tombol **Kirim Ulang Email Key**.
- [x] Bangun **Manajemen Paket Harga (`/admin/packages`)**: CRUD paket harga (ubah nama, durasi, harga IDR, badge, fitur, urutan, status aktif).
- [x] Bangun **Manajemen Rilis APK (`/admin/releases`)** & **Pengaturan Aplikasi (`/admin/settings`)**: upload file `.apk` ke `storage/app/releases/` (auto-hitung size & SHA-256, tandai rilis terbaru) serta form edit `app_configs` (`min_app_version_code`, `maintenance_mode`, `announcement_text`, `support_email`, `support_whatsapp`).
- [x] Feature Test: proteksi auth admin, CRUD paket, aksi lisensi (create, reset device, revoke), upload APK & verifikasi `is_latest`, kirim ulang email order, dan update `app_configs`.
- [ ] **Verification Gate & Commit:** `php artisan test && npm run build` -> `git commit -m "feat(phase-3): panel admin lengkap, manajemen paket, order, lisensi, dan rilis apk"`

---

## Fase 4: Hardening Produksi & Deploy ke cPanel (`arcmove.web.id`)
- [ ] Audit keamanan: cek CSRF exclusion hanya pada `/api/webhooks/midtrans`, rate limiter aktif di seluruh endpoint publik, `APP_DEBUG=false`, tidak ada file `public/hot`, dan validasi batas ukuran upload PHP (`upload_max_filesize` / `post_max_size`) untuk file APK di cPanel.
- [ ] Uji end-to-end lokal dengan **Midtrans Sandbox** terlebih dahulu, lalu siapkan konfigurasi `.env` produksi (`MIDTRANS_IS_PRODUCTION=true`, Server Key & Client Key Production, SMTP cPanel, dan kunci Ed25519 produksi).
- [ ] Deploy ke `~/arcmove-web` di cPanel dan arahkan Document Root `~/public_html/arcmove.web.id` (pastikan folder `build/` tersalin rapi).
- [ ] Jalankan `php artisan migrate:fresh --seed --force`, `php artisan arcmove:generate-keys`, dan cache Laravel (`config:cache`, `route:cache`, `view:cache`).
- [ ] Set Notification URL di dashboard **Midtrans Production** ke `https://arcmove.web.id/api/webhooks/midtrans`.
- [ ] Uji live transaksi 1x (paket uji kecil atau transaksi nyata) -> verifikasi webhook `200 OK`, key terbit di halaman sukses, email SMTP masuk ke inbox, file APK terunduh, dan endpoint `/api/v1/license/activate` siap dipakai Sub-Fase 2B Android.