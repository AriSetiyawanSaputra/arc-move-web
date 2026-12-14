# ArcMove Web Platform (`arcmove-web`)

Platform web komersial tunggal (**Single Domain: `https://arcmove.web.id`**) berbasis Laravel untuk **ArcMove — Aplikasi Analisis Papan Catur & Pelatih Evaluasi Langkah Berbasis Engine Stockfish untuk Android (ARM64, Non-Root)**.

---

## Ringkasan Arsitektur

| Modul | Prefix / Endpoint | Deskripsi |
| :--- | :--- | :--- |
| **Storefront Publik & Legal** | `/`, `/cek-pesanan`, `/syarat-ketentuan`, `/kebijakan-privasi`, `/kebijakan-refund` | Etalase produk, harga paket dinamis, FAQ interaktif, pencarian pesanan ulang, dan 3 halaman legal kepatuhan Midtrans Production. |
| **Checkout & Pengiriman Instan** | `/checkout/{package:slug}`, `POST /checkout`, `/order/{access_token}`, `/order/{access_token}/status`, `/order/{access_token}/download` | Guest checkout terintegrasi Midtrans Snap, polling status pembayaran tiap 3 detik, kartu License Key 1-klik salin, dan unduhan APK privat dari `storage/app/releases/`. |
| **Webhook Midtrans** | `POST /api/webhooks/midtrans` | Verifikasi SHA-512 (`hash_equals`), `DB::transaction()` + `lockForUpdate()` 100% idempoten, penerbitan License Key otomatis, auto-revoke saat refund/chargeback, dan pengiriman `OrderFulfilledMail` via SMTP cPanel dalam blok `try-catch`. |
| **API Lisensi Android** | `POST /api/v1/license/activate`, `POST /api/v1/license/verify` | Wajib `User-Agent: ArcMoveAndroid/*` & `Accept: application/json`, penguncian 1 perangkat (`device_hash`), sesi Bearer SHA-256, tanda tangan **Ed25519** (offline grace 48 jam), dan `app_config` dinamis. |
| **Panel Admin Terpadu** | `/admin/login`, `/admin`, `/admin/licenses`, `/admin/orders`, `/admin/packages`, `/admin/releases`, `/admin/settings` | Dashboard metrik, buat/reset/perpanjang/revoke lisensi, detail order + raw webhook + kirim ulang email, CRUD paket, upload APK privat (auto size + SHA-256), dan pengaturan global `app_configs`. |

---

## Prasyarat Lingkungan

- **PHP 8.3+** dengan ekstensi wajib: `sodium` (`ext-sodium`), `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`.
- **MySQL 8.0+** (InnoDB, `utf8mb4_unicode_ci`).
- **Node.js 20+ & NPM** (untuk build aset Vite `public/build`).
- **Kompatibel Shared Hosting cPanel** (tanpa Redis, Horizon, maupun Supervisor daemon wajib).

---

## Instalasi Lokal (Development)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan arcmove:generate-keys --write
php artisan migrate:fresh --seed
npm install
npm run build
```

Pengujian otomatis:

```bash
php artisan test
./vendor/bin/pint --test
```

---

## Panduan Deploy Produksi ke Shared Hosting cPanel (`arcmove.web.id`)

### 1. Persiapan File & Document Root
1. Unggah seluruh proyek (kecuali `node_modules/`, `.env`, dan `public/hot`) ke `~/arcmove-web` di cPanel.
2. Pastikan aset Vite sudah di-build (`npm run build`) dan folder `public/build/` ikut tersalin. Pastikan **tidak ada** file `public/hot`.
3. Arahkan **Document Root** domain `arcmove.web.id` ke `~/arcmove-web/public` (atau gunakan symlink/struktur publik standar cPanel).
4. Salin `.user.ini.example` menjadi `public/.user.ini` agar batas upload APK mendukung hingga `128M`:
   ```ini
   upload_max_filesize = 128M
   post_max_size = 128M
   max_execution_time = 120
   max_input_time = 120
   memory_limit = 256M
   ```
5. Pastikan direktori `storage/app/releases/`, `storage/logs/`, dan `bootstrap/cache/` memiliki izin tulis (`0775`).

### 2. Konfigurasi `.env` Produksi
Salin `.env.example` ke `.env` di server cPanel dan lengkapi seluruh nilai produksi:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://arcmove.web.id`
- `DB_*` — Kredensial database MySQL 8.0 cPanel.
- `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`.
- `MAIL_*` — Kredensial SMTP cPanel (`support@arcmove.web.id`, port `465`, `MAIL_SCHEME=smtps`).
- `MIDTRANS_IS_PRODUCTION=true`, `MIDTRANS_MERCHANT_ID`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_SERVER_KEY` (kosongkan `MIDTRANS_SNAP_URL` agar otomatis memakai URL Production).
- `ARCMOVE_ADMIN_EMAIL` & `ARCMOVE_ADMIN_PASSWORD` (gunakan kata sandi produksi yang kuat sebelum seeding pertama).

### 3. Inisialisasi Database, Kunci Ed25519 & Cache Produksi
Jalankan perintah berikut melalui SSH / Terminal cPanel di folder `~/arcmove-web`:

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan arcmove:generate-keys --write
php artisan migrate --force
php artisan db:seed --force
php artisan optimize
```

> Salin nilai `ARCMOVE_ED25519_PUBLIC_KEY` (32-byte Base64) ke `local.properties` proyek Android ArcMove v2.0. **Jangan pernah** membagikan `ARCMOVE_ED25519_PRIVATE_KEY`.

### 4. Konfigurasi Midtrans Production & Verifikasi Live
1. Masuk ke **Midtrans Dashboard (Production) -> Settings -> Payment Notification URL**.
2. Set Notification URL ke:
   ```
   https://arcmove.web.id/api/webhooks/midtrans
   ```
3. Unggah file rilis `.apk` pertama melalui `/admin/releases` agar pembeli dapat langsung mengunduh setelah lunas.
4. Lakukan uji transaksi live 1× dan verifikasi:
   - Webhook mengembalikan `200 OK` dan menerbitkan tepat 1 License Key.
   - Halaman `/order/{access_token}` otomatis menampilkan License Key & tombol unduh APK.
   - Email `OrderFulfilledMail` masuk ke inbox pembeli.
   - Endpoint `POST /api/v1/license/activate` dan `POST /api/v1/license/verify` sukses dengan header `User-Agent: ArcMoveAndroid/2.0`.
