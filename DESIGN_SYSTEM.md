---

## 3. File `DESIGN_SYSTEM.md`

```markdown
# DESIGN_SYSTEM.md — ArcMove Web (`arcmove.web.id`)

## 1. Arah Visual & Karakter
- **Storefront Publik (`/`):** Estetika **Modern Tactical Dark-Light Hybrid** — bersih, kredibel, dan terasa seperti perangkat lunak analisis profesional (bukan situs jualan generik yang ramai). Hero bernuansa gelap presisi (`Slate-950`) dengan aksen **Royal Blue (`#2563EB`)** yang selaras dengan warna Panah #1 Stockfish di aplikasi ArcMove, dipadukan seksi harga & FAQ berlatar terang (`White` / `Slate-50`) agar nyaman dibaca dan meyakinkan untuk verifikasi Midtrans.
- **Panel Admin (`/admin/*`):** Estetika **Clean Operational Dashboard** berlatar terang (`Slate-50` + kartu putih border `Slate-200`) dengan sidebar gelap ramping (`Slate-900`), padat informasi namun tetap lega di layar desktop maupun tablet/HP.

## 2. Palet Warna (Tailwind CSS)
| Peran | Warna / Token | Kode Hex | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Primary Brand** | `blue-600` / hover `blue-700` | `#2563EB` / `#1D4ED8` | Tombol CTA utama, highlight paket pilihan, link aktif |
| **Dark Surface** | `slate-950` / `slate-900` | `#020617` / `#0F172A` | Hero storefront, footer, sidebar admin |
| **Light Canvas** | `slate-50` / `white` | `#F8FAFC` / `#FFFFFF` | Latar halaman checkout, order, FAQ, dan area konten admin |
| **Text Primary** | `slate-900` (terang) / `slate-50` (gelap) | `#0F172A` / `#F8FAFC` | Judul & isi utama |
| **Text Muted** | `slate-600` / `slate-400` | `#475569` / `#94A3B8` | Subjudul, metadata, label form |
| **Border** | `slate-200` / `slate-800` | `#E2E8F0` / `#1E293B` | Garis pemisah kartu, tabel, input |
| **Success** | `emerald-600` (`emerald-50` bg) | `#059669` | Status `Paid`, Lisensi `Active`, tombol salin berhasil |
| **Warning** | `amber-600` (`amber-50` bg) | `#D97706` | Status `Pending`, mendekati kadaluarsa |
| **Danger** | `rose-600` (`rose-50` bg) | `#E11D48` | Status `Revoked`, `Failed`, `Refunded`, aksi destruktif |

## 3. Tipografi
- **UI & Heading:** `Plus Jakarta Sans` atau `Inter` (via Google Fonts / font lokal Vite).
- **Monospace (Wajib untuk Kode):** `JetBrains Mono` atau `ui-monospace` khusus untuk tampilan:
  - License Key (`ARCM-XXXX-XXXX-XXXX`)
  - Order Code (`ARCM-20261214-XXXXXX`)
  - Device Hash & SHA-256 Checksum APK.

## 4. Komponen & Pola Interaksi (Blade + Alpine.js)
- **Tanpa framework JS berat:** Gunakan **Alpine.js** murni untuk interaktivitas ringan:
  - Modal checkout cepat & pemicu `window.snap.pay(snapToken)`.
  - Auto-polling status pesanan di `/order/{access_token}` (setiap 3 detik saat `pending`, berhenti otomatis saat `paid`/`expired`/`failed`).
  - Tombol **Salin License Key** 1-klik dengan umpan balik teks *"Tersalin!"* selama 2 detik.
  - Accordion FAQ di landing page.
  - Drawer sidebar responsif di panel admin untuk layar mobile.
  - Dialog konfirmasi untuk aksi sensitif admin (**Reset Device** dan **Revoke**).
- **Format Mata Uang:** Selalu tampilkan harga dalam format Indonesia rapi (`Rp 49.000`, `Rp 119.000`, `Rp 249.000`) menggunakan helper Blade.
- **Kartu Paket Harga:** Paket dengan `badge_text` ("Paling Laris") diberi border `ring-2 ring-blue-600` dan posisi visual sedikit menonjol.