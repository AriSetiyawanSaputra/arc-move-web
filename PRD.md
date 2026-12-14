# Product Requirements Document (PRD)
## ArcMove Web Platform — Storefront, Payment Gateway, Admin Panel & License API

| Metadata Dokumen | Detail |
| :--- | :--- |
| **Nama Proyek** | ArcMove Web Platform (`arcmove-web`) |
| **Versi Dokumen** | 2.0.0 (Commercial Release) |
| **Tanggal** | 14 Desember 2026 |
| **Domain Produksi** | `https://arcmove.web.id` (Single Domain Architecture) |
| **Target Klien** | ArcMove Android v2.0 (ARM64, Non-Root) |
| **Status** | Approved for Implementation |

---

## 1. Ringkasan Eksekutif

**ArcMove Web Platform** adalah aplikasi web komersial tunggal berbasis Laravel yang berjalan di domain utama **`https://arcmove.web.id`**. Platform ini menyatukan seluruh kebutuhan operasional bisnis dan teknis dalam satu *codebase* dan satu database MySQL:

1. **Storefront Komersial (`/`):** Etalase penjualan aplikasi Android ArcMove, *guest checkout* terintegrasi **Midtrans Snap (Production/Sandbox)**, pengiriman instan **License Key + File APK** di halaman pesanan & email, serta fitur **Cek Pesanan**.
2. **Panel Admin Terpadu (`/admin`):** Dashboard pengelolaan lisensi, transaksi pembayaran, paket harga dinamis, distribusi rilis APK, konfigurasi aplikasi global (`app_config`), dan kontak dukungan resmi.
3. **License API Android (`/api/v1/license/*`):** Endpoint aktivasi dan verifikasi lisensi berstandar kriptografi **Ed25519** (mendukung *offline grace period* 48 jam) dengan penguncian 1 perangkat (`device_hash`).

---

## 2. Stack Teknologi & Infrastruktur

| Lapisan | Teknologi / Spesifikasi |
| :--- | :--- |
| **Backend Framework** | Laravel (PHP 8.3+), Eloquent ORM, `ext-sodium` (Ed25519) |
| **Frontend Stack** | Blade Templates + Tailwind CSS + Alpine.js (Vite Build) |
| **Database** | MySQL 8.0 (tunggal untuk storefront, admin, dan API) |
| **Payment Gateway** | Midtrans Snap API (QRIS, GoPay, Dana, ShopeePay, Virtual Account) |
| **Email Transaksional** | SMTP cPanel (`support@arcmove.web.id`) |
| **Hosting Target** | Shared Hosting cPanel (tanpa ketergantungan wajib Redis/Supervisor) |

---

## 3. Batasan Ruang Lingkup (Scope Freeze)

1. **Tanpa Fitur AI / Gemini:** Tidak ada endpoint AI, kuota AI, cache AI, maupun pemisahan tier fitur `STANDARD` vs `PRO`. Seluruh pembeli memperoleh akses fitur penuh sesuai durasi lisensi.
2. **Arsitektur Satu Domain (`arcmove.web.id`):** Tidak menggunakan subdomain `admin.arcmove.web.id`. Seluruh rute publik, admin (`/admin`), webhook, dan API (`/api/v1/...`) dilayani dari satu domain dan satu folder `public/build`.
3. **Guest Checkout:** Pembeli tidak diwajibkan mendaftar atau login untuk bertransaksi; cukup memasukkan Email aktif dan nomor WhatsApp.
4. **Kepatuhan Midtrans Production:** Seluruh materi pemasaran memposisikan ArcMove secara profesional sebagai **"Aplikasi Analisis Papan Catur & Pelatih Evaluasi Langkah Berbasis Engine Stockfish untuk Android"**. Dilarang menggunakan istilah *"cheat"*, *"hack"*, *"bot curang"*, *"auto-win"*, atau mencantumkan logo/merek dagang pihak ketiga secara eksplisit di halaman publik.

---

## 4. Arsitektur Routing

| Zona | Endpoint / Prefix | Fungsi Utama |
| :--- | :--- | :--- |
| **Storefront Publik** | `/`, `/checkout/{package:slug}`, `/order/{access_token}`, `/order/{access_token}/status`, `/order/{access_token}/download`, `/cek-pesanan` | Landing page, checkout Midtrans Snap, status pesanan real-time, download APK terproteksi, dan pencarian pesanan ulang. |
| **Halaman Legal** | `/syarat-ketentuan`, `/kebijakan-privasi`, `/kebijakan-refund` | Kepatuhan verifikasi Midtrans Production dan transparansi kebijakan produk digital. |
| **Panel Admin** | `/admin/login`, `/admin`, `/admin/licenses`, `/admin/orders`, `/admin/packages`, `/admin/releases` | Manajemen operasional penuh untuk lisensi, transaksi, harga, rilis APK, dan konfigurasi global. |
| **API & Webhook** | `POST /api/v1/license/activate`, `POST /api/v1/license/verify`, `POST /api/webhooks/midtrans` | Aktivasi/verifikasi lisensi Android dan penerimaan notifikasi pembayaran otomatis Midtrans. |

---

## 5. Spesifikasi Fungsional

### 5.1 Modul Storefront Publik

#### A. Halaman Utama (`/`)
- **Navbar:** Logo ArcMove, tautan navigasi (`Fitur`, `Harga`, `Cara Aktivasi`, `FAQ`), tombol **Cek Pesanan**, dan CTA **Beli Sekarang**.
- **Hero Section:** Proposisi nilai utama (engine Stockfish lokal ARM64, tanpa root, dukungan offline 48 jam, aktivasi instan), slot visual demo aplikasi, dan tombol CTA ke daftar harga.
- **Daftar Paket Harga Dinamis:** Diambil langsung dari tabel `packages` (aktif, urut berdasarkan `sort_order`). Data awal (*seeder*, dapat diubah dari Panel Admin):
  1. **Akses 30 Hari** (`duration_days = 30`, `is_lifetime = false`, harga contoh `Rp 49.000`).
  2. **Akses 90 Hari** (`duration_days = 90`, `is_lifetime = false`, harga contoh `Rp 119.000`, badge `"Paling Populer"`).
  3. **Akses Lifetime** (`duration_days = null`, `is_lifetime = true`, harga contoh `Rp 249.000`, badge `"Sekali Bayar"`).
- **Panduan 3 Langkah & FAQ:** Menjelaskan spesifikasi minimum (Android ARM64, non-root), kebijakan **1 License Key = 1 Perangkat**, prosedur **Reset Device** saat ganti HP via WhatsApp dukungan, serta izin *Install Unknown Apps*.
- **Footer Resmi (Wajib Midtrans):** Tautan ke seluruh halaman legal, Cek Pesanan, serta kontak Email & WhatsApp resmi yang diambil secara dinamis dari konfigurasi admin.

#### B. Checkout & Midtrans Snap (`/checkout/{package:slug}`)
- Form input: **Nama Pembeli** (opsional), **Email Aktif** (wajib), **Nomor WhatsApp** (wajib), serta checkbox persetujuan Syarat & Ketentuan dan Kebijakan Refund.
- `POST /checkout` membuat record `orders` berstatus `pending` dengan `order_code` unik (`ARCM-YYYYMMDD-XXXXXX`), `access_token` acak (UUID v4), dan `amount_idr` yang diambil **100% dari database**.
- Backend meminta `snap_token` ke Midtrans Snap API, menyimpannya ke database, dan frontend membuka popup `window.snap.pay(snapToken)`.
- Setelah pembayaran selesai/pending di popup Snap, browser mengarahkan pembeli ke `/order/{access_token}`.
- **Aturan Keamanan:** Callback JavaScript `onSuccess` di browser **tidak boleh** menerbitkan License Key; penerbitan key hanya dilakukan oleh server via Webhook Midtrans.

#### C. Halaman Pesanan & Pengiriman Instan (`/order/{access_token}`)
- **Status `pending`:** Menampilkan tombol **Lanjutkan Pembayaran** (memakai `midtrans_snap_token` yang sama) dan melakukan *polling* otomatis via Alpine.js ke `GET /order/{access_token}/status` setiap 3 detik.
- **Status `paid`:** Menampilkan kartu **License Key (`ARCM-XXXX-XXXX-XXXX`)** dengan tombol salin 1-klik, kartu **Download Aplikasi ArcMove** (versi terbaru, ukuran file, checksum SHA-256, tombol unduh), dan panduan aktivasi 3 langkah.
- **Status `expired` / `failed` / `refunded`:** Menampilkan keterangan status dan tombol untuk membuat pesanan baru.

#### D. Download File APK Terproteksi (`GET /order/{access_token}/download`)
- File `.apk` disimpan di direktori privat `storage/app/releases/` (tidak dapat diakses langsung lewat URL publik).
- Controller memvalidasi bahwa order berstatus `paid` dan lisensi terkait tidak `revoked`, lalu mengirimkan rilis terbaru (`app_releases.is_latest = true`) dengan header `Content-Disposition: attachment; filename="ArcMove-v{version_name}.apk"` dan MIME `application/vnd.android.package-archive`.

#### E. Cek Pesanan (`/cek-pesanan`) & Halaman Legal
- **Cek Pesanan:** Input `order_code` + `buyer_email` (dilindungi *rate limiter*). Jika cocok, redirect ke `/order/{access_token}` agar pembeli dapat melihat kembali License Key dan mengunduh pembaruan APK kapan saja.
- **Halaman Legal (`/syarat-ketentuan`, `/kebijakan-privasi`, `/kebijakan-refund`):** Memuat ketentuan lisensi 1 perangkat, privasi data (`email`, `whatsapp`, `device_hash`), kebijakan non-refund untuk produk lisensi digital instan, serta kontak resmi Email & WhatsApp.

---

### 5.2 Modul Webhook Midtrans & Email SMTP cPanel

#### A. Endpoint Webhook (`POST /api/webhooks/midtrans`)
1. **Verifikasi Signature:** Hitung `sha512(order_id + status_code + gross_amount + MIDTRANS_SERVER_KEY)` dan bandingkan dengan `signature_key` menggunakan `hash_equals()`. Tolak dengan HTTP `403` jika tidak cocok.
2. **Validasi Order & Nominal:** Pastikan `order_code` ditemukan (`404` jika tidak) dan `gross_amount` sesuai dengan `orders.amount_idr`.
3. **Idempotensi & Penerbitan Key (`DB::transaction` + `lockForUpdate`):**
   - Simpan `raw_webhook_payload`, `payment_type`, dan `midtrans_transaction_id`.
   - Jika `transaction_status == 'settlement'` atau (`capture` + `fraud_status == 'accept'`):
     - Jika `$order->status === 'paid'` dan `$order->license_id !== null`, langsung kembalikan `200 OK` tanpa membuat key baru.
     - Buat 1 record baru di `licenses` (`ARCM-XXXX-XXXX-XXXX`, tanpa karakter ambigu `0/O/1/I`, `status = 'active'`, `duration_days` & `is_lifetime` dari paket). Masa aktif dihitung mulai saat aktivasi pertama di HP (`activated_at`) agar pembeli tidak dirugikan.
     - Tautkan `orders.license_id`, ubah `orders.status = 'paid'`, dan isi `orders.paid_at = now()`.
   - Jika `expire` -> `expired`; jika `cancel`/`deny` -> `failed` (hanya bila masih `pending`).
   - Jika `refund`/`partial_refund`/`chargeback` -> ubah `orders.status = 'refunded'` dan otomatis ubah `licenses.status = 'revoked'`.

#### B. Pengiriman Email Otomatis (SMTP cPanel)
- Mailable `OrderFulfilledMail` dikirim menggunakan driver SMTP cPanel setelah transaksi database *commit*, berisi: Nomor Pesanan, Paket, **License Key**, tautan ke `/order/{access_token}`, panduan aktivasi, dan kontak dukungan.
- Proses pengiriman email dibungkus `try-catch` dengan pencatatan status di `orders.email_sent_at` dan `orders.email_error`. Kegagalan sementara SMTP **tidak boleh** menggagalkan respons `200 OK` ke Midtrans; admin dapat mengirim ulang dari panel admin.

---

### 5.3 Modul API Lisensi Android (`/api/v1/license/*`)

Kompatibel penuh dengan **ArcMove Android v2.0 (Sub-Fase 2B)**:

- **Header Wajib:** `User-Agent: ArcMoveAndroid/2.0` (diawali `ArcMoveAndroid/`) dan `Accept: application/json`.
- **Kriptografi Ed25519:** Menggunakan `ext-sodium` (`sodium_crypto_sign_detached`). Sediakan command Artisan `php artisan arcmove:generate-keys` untuk menghasilkan `ARCMOVE_ED25519_PRIVATE_KEY` (64-byte raw Base64, hanya di `.env` server) dan `ARCMOVE_ED25519_PUBLIC_KEY` (32-byte raw Base64, untuk `local.properties` Android).
- **Offline Grace Period (48 Jam):** `signed_offline_payload` berisi string JSON ringkas `payload`, `signature` (Base64 raw 64-byte), `algorithm: "Ed25519"`, dan `valid_until` (`now + 48 jam`, tidak melebihi `expires_at`).

#### A. `POST /api/v1/license/activate`
- **Request:** `{ "license_key", "device_hash", "device_model", "app_version_code" }`
- **Validasi:** Cek `maintenance_mode` (`503`), keberadaan key (`404`), status `revoked` (`403`), status `expired` (`403`), dan penguncian 1 perangkat (`device_hash` berbeda -> `403 DEVICE_MISMATCH`; `device_hash` sama -> izinkan re-aktivasi). Jika aktivasi pertama (`activated_at == null`), set `activated_at = now()` dan hitung `expires_at` (kecuali Lifetime).
- **Response `200 OK`:** Mengembalikan `session_token` (hash SHA-256 disimpan di DB), `plan: "FULL"`, `expires_at`, `server_time_ms`, `signed_offline_payload`, dan `app_config`.

#### B. `POST /api/v1/license/verify`
- **Header Tambahan:** `Authorization: Bearer <session_token>`
- **Request:** `{ "license_key", "device_hash", "app_version_code" }`
- **Validasi:** Cocokkan `license_key`, `device_hash`, dan hash `session_token` (`401 INVALID_SESSION` jika gagal), cek `revoked`/`expired`, perbarui `last_verified_at`, lalu terbitkan `signed_offline_payload` baru (+48 jam) beserta `app_config` terkini.

---

### 5.4 Modul Panel Admin (`/admin`)

Dilindungi middleware autentikasi admin (tanpa registrasi publik; akun dibuat lewat Seeder/Artisan):

1. **Dashboard (`/admin`):** Ringkasan total pendapatan lunas, transaksi bulan ini, lisensi aktif, perangkat terikat, versi APK aktif, serta 5 transaksi & aktivasi terbaru.
2. **Manajemen Lisensi (`/admin/licenses`):** Pencarian/filter, buat lisensi manual (30 Hari / 90 Hari / Lifetime + catatan), salin key 1-klik, **Reset Device**, perpanjang masa aktif, dan **Revoke / Aktifkan Kembali**.
3. **Manajemen Order (`/admin/orders`):** Filter status Midtrans, detail transaksi + raw JSON webhook, status pengiriman email, tautan ke halaman pesanan pembeli, dan tombol **Kirim Ulang Email Key**.
4. **Manajemen Paket Harga (`/admin/packages`):** CRUD penuh untuk nama, slug, durasi, harga IDR, badge, daftar fitur, urutan, dan toggle aktif/nonaktif.
5. **Manajemen Rilis APK & Konfigurasi Global (`/admin/releases`):**
   - Upload file `.apk` ke `storage/app/releases/`, input `version_code`, `version_name`, `release_notes`, hitung ukuran & SHA-256 otomatis, dan kelola riwayat rilis.
   - Pengaturan `app_configs`: `min_app_version_code`, `maintenance_mode`, `announcement_text`, `support_email`, dan `support_whatsapp`.

---

## 6. Keamanan & Kesiapan Produksi cPanel

- **Proteksi Rahasia:** `MIDTRANS_SERVER_KEY`, `ARCMOVE_ED25519_PRIVATE_KEY`, dan kredensial SMTP hanya disimpan di `.env` produksi (tidak di-commit ke Git).
- **Rate Limiting:** Diterapkan pada `/admin/login`, `/cek-pesanan`, `/checkout`, serta endpoint `/api/v1/license/*`.
- **Konfigurasi Upload APK:** Pastikan `upload_max_filesize` dan `post_max_size` di PHP cPanel diatur minimal `128M`.
- **Single Document Root:** Arahkan Document Root `arcmove.web.id` langsung ke `public` proyek (atau salin satu folder `public/build` ke `~/public_html/arcmove.web.id`) agar aset Vite selalu sinkron.

---

## 7. Kriteria Penerimaan (Definition of Done)

1. Pembeli dapat memilih paket di `arcmove.web.id`, membayar via Midtrans Snap (Sandbox & Production), dan menerima **License Key + link download APK** secara otomatis di `/order/{access_token}` serta inbox Email SMTP cPanel.
2. Webhook Midtrans menolak signature tidak valid (`403`), bersifat idempoten terhadap notifikasi ganda, dan otomatis me-revoke lisensi saat terjadi refund/chargeback.
3. File APK tidak dapat diakses langsung tanpa `access_token` dari order berstatus `paid`.
4. Endpoint `/api/v1/license/activate` dan `/api/v1/license/verify` lulus verifikasi Ed25519, penguncian 1 perangkat, Reset Device, Revoke, dan `app_config`.
5. Panel `/admin` dapat mengelola lisensi, order, paket harga, rilis APK, dan konfigurasi kontak tanpa menyentuh database secara manual.
6. Seluruh unit & feature test (`php artisan test`) serta build aset (`npm run build`) lulus 100% tanpa error.