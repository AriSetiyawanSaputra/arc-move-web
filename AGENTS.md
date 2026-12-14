# AGENTS.md — Panduan Eksekusi AI Coding Agent (`arcmove-web`)

Dokumen ini berisi aturan wajib bagi AI coding agent (Antigravity IDE) yang mengerjakan proyek **ArcMove Web Platform (`arcmove-web`)**.

---

## 1. Sumber Kebenaran Tunggal (Source of Truth)
Sebelum menulis atau mengubah kode, selalu rujuk 4 dokumen di root proyek:
1. **`PRD.md`** — Spesifikasi fungsional, kontrak API Android, alur Midtrans, dan aturan kepatuhan.
2. **`ERD.md`** — Skema 6 tabel MySQL, tipe kolom, *foreign key*, dan indeks.
3. **`DESIGN_SYSTEM.md`** — Standar Blade + Tailwind CSS + Alpine.js.
4. **`TASKS.md`** — Daftar tugas bertahap per fase beserta *verification gate*.

Kerjakan **hanya fase yang diminta pengguna** saat ini. Jangan melompat ke fase berikutnya tanpa instruksi eksplisit.

---

## 2. Batasan Keras (Hard Constraints)
- **TIDAK ADA fitur AI / Gemini:** Jangan pernah membuat route, controller, service, kolom database, atau UI yang berhubungan dengan AI/Gemini.
- **Satu Domain Tunggal (`arcmove.web.id`):** Jangan gunakan `Route::domain('admin....')`. Seluruh rute publik, admin (`/admin`), webhook (`/api/webhooks/midtrans`), dan API Android (`/api/v1/license/*`) berjalan pada satu domain utama.
- **Tanpa Hardcoded Secrets:** `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `ARCMOVE_ED25519_PRIVATE_KEY`, dan kredensial SMTP wajib dibaca melalui `config(...)` dari `.env`.
- **Kepatuhan Copywriting Midtrans Production:** Di seluruh halaman publik (`resources/views/storefront/*`, halaman legal, dan email), **dilarang keras** menggunakan kata *"cheat"*, *"hack"*, *"bot curang"*, *"auto-win"*, atau mencantumkan merek dagang *Chess.com*. Gunakan positioning resmi: *"Aplikasi Analisis Papan Catur & Pelatih Evaluasi Langkah Berbasis Engine Stockfish untuk Android"*.
- **Penyimpanan APK Privat:** File `.apk` wajib disimpan di disk privat (`storage/app/releases/`), tidak pernah di `public/`. Unduhan hanya dilayani via `GET /order/{access_token}/download` setelah validasi status `paid` dan lisensi tidak `revoked`.

---

## 3. Standar Teknis Laravel & Keamanan
1. **Validasi Input:** Gunakan kelas `FormRequest` terpisah untuk setiap endpoint/form (checkout, aktivasi/verifikasi API, CRUD admin).
2. **Keamanan Checkout:** `amount_idr` pada `orders` wajib diambil 100% dari `packages.price_idr` di database, tidak pernah dari payload request browser.
3. **Webhook Midtrans Idempoten:**
   - Wajib verifikasi `signature_key` (`sha512(order_id + status_code + gross_amount + server_key)`) menggunakan `hash_equals()`.
   - Wajib membungkus pembaruan status order dan pembuatan lisensi di dalam `DB::transaction()` + `Order::where('order_code', $orderId)->lockForUpdate()->first()`.
   - Pengiriman email `OrderFulfilledMail` dijalankan **setelah** transaksi DB *commit* dan dibungkus `try-catch` agar error SMTP cPanel tidak pernah membuat webhook gagal mengembalikan `200 OK`.
4. **Kriptografi Ed25519 (`ext-sodium`):**
   - Gunakan `sodium_crypto_sign_detached()` atas string JSON ringkas `payload`.
   - Format kunci: raw 64-byte Base64 untuk private key, raw 32-byte Base64 untuk public key (kompatibel 100% dengan BouncyCastle `Ed25519Signer` di Android).
   - `valid_until` = `now()->addHours(48)`, dan tidak boleh melebihi `expires_at` (kecuali `is_lifetime = true`).
5. **Kompatibilitas Shared Hosting cPanel:**
   - Jangan mewajibkan Redis, Horizon, atau Supervisor daemon agar fitur inti (checkout, webhook, email, API) berjalan normal.
   - Pastikan seluruh rute admin dan API dilindungi *rate limiter* Laravel bawaan.

---

## 4. Verification Gate Wajib (Sebelum Menyatakan Selesai)
Setiap akhir fase, jalankan seluruh perintah berikut di terminal dan pastikan lulus 100% tanpa error:
1. `php artisan test` (seluruh unit & feature test hijau).
2. `npm run build` (jika fase menyentuh Blade/Tailwind/Alpine/JS).
3. `./vendor/bin/pint --dirty` (jika Laravel Pint terpasang).
4. Perbarui tanda centang `[x]` untuk tugas yang selesai di `TASKS.md`.
5. Tampilkan ringkasan singkat: file yang dibuat/diubah, hasil test, dan perintah Git commit yang disarankan.