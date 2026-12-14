# Entity Relationship Diagram (ERD) & Skema Database

## ArcMove Web Platform (`arcmove-web`)

| Metadata Dokumen | Detail |
| :--- | :--- |
| **Nama Proyek** | ArcMove Web Platform (`arcmove-web`) |
| **Versi Skema** | 2.0.0 |
| **Database Engine** | MySQL 8.0+ (InnoDB, `utf8mb4_unicode_ci`) |
| **Acuan Utama** | `PRD.md` v2.0.0 |

---

## 1. Diagram Relasi Entitas (Mermaid ERD)

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string remember_token
        timestamp created_at
        timestamp updated_at
    }

    PACKAGES {
        bigint id PK
        string slug UK
        string name
        smallint duration_days "nullable (null = lifetime)"
        boolean is_lifetime
        int price_idr
        string badge_text "nullable"
        json features_json
        boolean is_active
        smallint sort_order
        timestamp created_at
        timestamp updated_at
    }

    LICENSES {
        bigint id PK
        string license_key UK "ARCM-XXXX-XXXX-XXXX"
        string status "active|expired|revoked"
        smallint duration_days "nullable"
        boolean is_lifetime
        timestamp activated_at "nullable"
        timestamp expires_at "nullable"
        char device_hash "64 hex, nullable"
        string device_model "nullable"
        char session_token_hash "64 hex, nullable"
        timestamp last_verified_at "nullable"
        text notes "nullable"
        timestamp created_at
        timestamp updated_at
    }

    ORDERS {
        bigint id PK
        string order_code UK "ARCM-YYYYMMDD-XXXXXX"
        char access_token UK "UUID v4"
        bigint package_id FK
        bigint license_id FK "nullable, UK"
        string buyer_name "nullable"
        string buyer_email
        string buyer_whatsapp
        int amount_idr
        string status "pending|paid|expired|failed|refunded"
        string payment_type "nullable"
        string midtrans_transaction_id "nullable"
        string midtrans_snap_token "nullable"
        json raw_webhook_payload "nullable"
        timestamp paid_at "nullable"
        timestamp email_sent_at "nullable"
        text email_error "nullable"
        timestamp created_at
        timestamp updated_at
    }

    APP_RELEASES {
        bigint id PK
        int version_code UK
        string version_name
        string file_path "storage/app/releases/..."
        bigint file_size_bytes
        char sha256_checksum "64 hex"
        text release_notes "nullable"
        boolean is_latest
        timestamp created_at
        timestamp updated_at
    }

    APP_CONFIGS {
        bigint id PK "singleton (id = 1)"
        int min_app_version_code
        boolean maintenance_mode
        text announcement_text "nullable"
        string support_email
        string support_whatsapp
        timestamp created_at
        timestamp updated_at
    }

    PACKAGES ||--o{ ORDERS : "dipesan melalui"
    LICENSES |o--o| ORDERS : "diterbitkan untuk"
```

---

## 2. Spesifikasi Detail Tabel

### 2.1 Tabel `users` (Akun Admin Panel)
Menyimpan kredensial administrator untuk mengakses `/admin`. Tidak ada registrasi publik.

| Kolom | Tipe Data (MySQL / Laravel) | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` (`id`) | `PK, AUTO_INCREMENT` | Primary key |
| `name` | `VARCHAR(100)` | `NOT NULL` | Nama admin |
| `email` | `VARCHAR(150)` | `NOT NULL, UNIQUE` | Email login admin |
| `password` | `VARCHAR(255)` | `NOT NULL` | Hash bcrypt/argon2 |
| `remember_token` | `VARCHAR(100)` | `NULL` | Token remember me |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamps Laravel |

---

### 2.2 Tabel `packages` (Paket Harga Dinamis)
Menyimpan daftar paket lisensi yang tampil di halaman depan `arcmove.web.id` dan dapat diubah dari `/admin/packages`.

| Kolom | Tipe Data (MySQL / Laravel) | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` (`id`) | `PK, AUTO_INCREMENT` | Primary key |
| `slug` | `VARCHAR(80)` | `NOT NULL, UNIQUE` | URL checkout (mis. `akses-30-hari`) |
| `name` | `VARCHAR(100)` | `NOT NULL` | Nama paket (mis. `Akses 30 Hari`) |
| `duration_days` | `SMALLINT UNSIGNED` | `NULL` | Jumlah hari aktif (`NULL` jika Lifetime) |
| `is_lifetime` | `BOOLEAN` | `NOT NULL, DEFAULT 0` | Penanda paket seumur hidup |
| `price_idr` | `INT UNSIGNED` | `NOT NULL` | Harga dalam Rupiah (sumber kebenaran checkout) |
| `badge_text` | `VARCHAR(50)` | `NULL` | Label promo (mis. `Paling Populer`) |
| `features_json` | `JSON` | `NOT NULL` | Array string daftar fitur pada kartu paket |
| `is_active` | `BOOLEAN` | `NOT NULL, DEFAULT 1` | Tampil/sembunyi di storefront |
| `sort_order` | `SMALLINT UNSIGNED` | `NOT NULL, DEFAULT 0` | Urutan tampilan di landing page |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamps Laravel |

**Indeks:** `INDEX idx_packages_active_sort (is_active, sort_order)`.

---

### 2.3 Tabel `licenses` (Lisensi Aplikasi Android)
Menyimpan seluruh License Key—baik yang diterbitkan otomatis oleh Webhook Midtrans maupun dibuat manual oleh admin.

| Kolom | Tipe Data (MySQL / Laravel) | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` (`id`) | `PK, AUTO_INCREMENT` | Primary key |
| `license_key` | `VARCHAR(24)` | `NOT NULL, UNIQUE` | Format `ARCM-XXXX-XXXX-XXXX` |
| `status` | `VARCHAR(20)` | `NOT NULL, DEFAULT 'active'` | Nilai: `active`, `expired`, `revoked` |
| `duration_days` | `SMALLINT UNSIGNED` | `NULL` | Durasi hari (digunakan saat aktivasi pertama) |
| `is_lifetime` | `BOOLEAN` | `NOT NULL, DEFAULT 0` | Jika `1`, `expires_at` selalu `NULL` |
| `activated_at` | `TIMESTAMP` | `NULL` | Waktu aktivasi pertama di perangkat Android |
| `expires_at` | `TIMESTAMP` | `NULL` | Dihitung `activated_at + duration_days` (null jika belum aktif/Lifetime) |
| `device_hash` | `CHAR(64)` | `NULL` | SHA-256 hex perangkat terikat (1 Key = 1 HP) |
| `device_model` | `VARCHAR(120)` | `NULL` | Model HP (mis. `TECNO KL7`) |
| `session_token_hash` | `CHAR(64)` | `NULL` | SHA-256 dari Bearer `session_token` aktif |
| `last_verified_at` | `TIMESTAMP` | `NULL` | Waktu terakhir Android memanggil `/verify` |
| `notes` | `TEXT` | `NULL` | Catatan admin / referensi pembeli manual |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamps Laravel |

**Indeks:**
- `UNIQUE idx_licenses_key (license_key)`
- `INDEX idx_licenses_status (status)`
- `INDEX idx_licenses_device_hash (device_hash)`

---

### 2.4 Tabel `orders` (Transaksi Midtrans)
Mencatat siklus transaksi dari pembuatan Snap Token hingga pelunasan, penerbitan lisensi, dan status pengiriman email.

| Kolom | Tipe Data (MySQL / Laravel) | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` (`id`) | `PK, AUTO_INCREMENT` | Primary key |
| `order_code` | `VARCHAR(32)` | `NOT NULL, UNIQUE` | Order ID Midtrans (`ARCM-YYYYMMDD-XXXXXX`) |
| `access_token` | `CHAR(36)` | `NOT NULL, UNIQUE` | UUID v4 untuk URL `/order/{access_token}` |
| `package_id` | `BIGINT UNSIGNED` | `NOT NULL, FK -> packages(id)` | `ON DELETE RESTRICT` |
| `license_id` | `BIGINT UNSIGNED` | `NULL, UNIQUE, FK -> licenses(id)` | `ON DELETE SET NULL`; terisi saat `paid` |
| `buyer_name` | `VARCHAR(100)` | `NULL` | Nama pembeli (opsional) |
| `buyer_email` | `VARCHAR(150)` | `NOT NULL` | Email tujuan pengiriman Key & Cek Pesanan |
| `buyer_whatsapp` | `VARCHAR(30)` | `NOT NULL` | Nomor WhatsApp pembeli |
| `amount_idr` | `INT UNSIGNED` | `NOT NULL` | Snapshot harga saat checkout (anti manipulasi) |
| `status` | `VARCHAR(20)` | `NOT NULL, DEFAULT 'pending'` | Nilai: `pending`, `paid`, `expired`, `failed`, `refunded` |
| `payment_type` | `VARCHAR(50)` | `NULL` | Metode bayar dari Midtrans (`qris`, `gopay`, `bank_transfer`, dll.) |
| `midtrans_transaction_id` | `VARCHAR(100)` | `NULL` | `transaction_id` dari payload webhook Midtrans |
| `midtrans_snap_token` | `VARCHAR(120)` | `NULL` | Snap token untuk membuka ulang popup pembayaran |
| `raw_webhook_payload` | `JSON` | `NULL` | Payload JSON terakhir dari Midtrans untuk audit |
| `paid_at` | `TIMESTAMP` | `NULL` | Waktu pembayaran terkonfirmasi lunas |
| `email_sent_at` | `TIMESTAMP` | `NULL` | Waktu email Key berhasil dikirim via SMTP |
| `email_error` | `TEXT` | `NULL` | Pesan error terakhir jika SMTP gagal |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamps Laravel |

**Indeks:**
- `UNIQUE idx_orders_code (order_code)`
- `UNIQUE idx_orders_access_token (access_token)`
- `UNIQUE idx_orders_license_id (license_id)` *(menjamin 1 order = maksimal 1 lisensi di level database)*
- `INDEX idx_orders_lookup (order_code, buyer_email)` *(optimasi halaman `/cek-pesanan`)*
- `INDEX idx_orders_status_created (status, created_at)` *(optimasi filter & dashboard admin)*

---

### 2.5 Tabel `app_releases` (Manajemen Rilis File APK)
Menyimpan metadata file `.apk` yang diunggah admin ke direktori privat `storage/app/releases/`.

| Kolom | Tipe Data (MySQL / Laravel) | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` (`id`) | `PK, AUTO_INCREMENT` | Primary key |
| `version_code` | `INT UNSIGNED` | `NOT NULL, UNIQUE` | Cocok dengan `versionCode` Android (mis. `2`) |
| `version_name` | `VARCHAR(30)` | `NOT NULL` | Nama versi (mis. `2.0.0`) |
| `file_path` | `VARCHAR(255)` | `NOT NULL` | Path relatif di disk privat (mis. `releases/ArcMove-v2.0.0.apk`) |
| `file_size_bytes` | `BIGINT UNSIGNED` | `NOT NULL` | Ukuran file dalam byte |
| `sha256_checksum` | `CHAR(64)` | `NOT NULL` | Hash SHA-256 file APK untuk verifikasi integritas |
| `release_notes` | `TEXT` | `NULL` | Catatan pembaruan versi |
| `is_latest` | `BOOLEAN` | `NOT NULL, DEFAULT 0` | Hanya 1 baris aktif sebagai rilis unduhan default |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamps Laravel |

**Indeks:** `INDEX idx_app_releases_latest (is_latest)`.

---

### 2.6 Tabel `app_configs` (Konfigurasi Global & Kontak Resmi)
Tabel *singleton* (selalu memiliki 1 baris dengan `id = 1`) untuk pengaturan aplikasi Android dan informasi kontak legal Midtrans.

| Kolom | Tipe Data (MySQL / Laravel) | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` (`id`) | `PK` | Selalu `1` |
| `min_app_version_code` | `INT UNSIGNED` | `NOT NULL, DEFAULT 2` | Versi minimum Android yang diizinkan |
| `maintenance_mode` | `BOOLEAN` | `NOT NULL, DEFAULT 0` | Sakelar maintenance global |
| `announcement_text` | `TEXT` | `NULL` | Pesan banner info di aplikasi Android |
| `support_email` | `VARCHAR(150)` | `NOT NULL` | Email resmi (tampil di footer, halaman legal, email) |
| `support_whatsapp` | `VARCHAR(30)` | `NOT NULL` | Nomor WhatsApp resmi format internasional (`628...`) |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamps Laravel |

---

## 3. Aturan Integritas & Catatan Implementasi

1. **Idempotensi Webhook Midtrans:**
   - Pada `POST /api/webhooks/midtrans`, gunakan `Order::where('order_code', $orderId)->lockForUpdate()->first()` di dalam `DB::transaction()`.
   - Ditambah constraint `UNIQUE` pada `orders.license_id`, secara matematis mustahil satu pesanan menghasilkan dua License Key meskipun Midtrans mengirim notifikasi webhook secara bersamaan (*race condition*).
2. **Penghapusan Paket (`ON DELETE RESTRICT`):**
   - Paket yang sudah pernah dipesan tidak boleh dihapus permanen agar riwayat transaksi tetap utuh. Admin cukup menonaktifkan (`is_active = false`) agar paket tidak lagi tampil di storefront.
3. **Sinkronisasi `app_config` ke Android:**
   - Field `latest_version_name` pada respons JSON `/api/v1/license/*` diambil dinamis dari `app_releases` (`where('is_latest', true)`), sedangkan `download_url` mengarah ke `https://arcmove.web.id/cek-pesanan`.
4. **Seeder Awal (`DatabaseSeeder`):**
   - 1 akun admin default (email & password dari `.env` atau default awal yang wajib segera diganti).
   - 3 paket contoh (`Akses 30 Hari` Rp 49.000, `Akses 90 Hari` Rp 119.000, `Akses Lifetime` Rp 249.000).
   - 1 baris `app_configs` (`id = 1`, `min_app_version_code = 2`, `maintenance_mode = false`, `support_email`, `support_whatsapp`).