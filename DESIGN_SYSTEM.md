# Design System (DESIGN_SYSTEM.md)

## ArcMove Web Platform (`arcmove-web`)

| Metadata Dokumen | Detail |
| :--- | :--- |
| **Stack UI** | Laravel Blade + Tailwind CSS + Alpine.js (Vite) |
| **Gaya Visual** | Modern Precision SaaS — Bersih, Profesional, Terpercaya |
| **Target Utama** | Mobile-First (pembeli Android) & Desktop-First (Panel Admin) |

---

## 1. Filosofi Visual
Antarmuka **ArcMove Web Platform** harus memancarkan kesan **presisi, aman, dan profesional**—baik untuk membangun kepercayaan calon pembeli saat checkout Midtrans maupun menjaga kenyamanan operasional di Panel Admin.
- **Storefront (`/`):** Latar terang bersih (`slate-50` / `white`) dengan kontras tinggi pada bagian Hero gelap (`slate-950`) agar visual aplikasi Android menonjol.
- **Panel Admin (`/admin`):** Layout *sidebar + content area* yang padat informasi namun lega dibaca (`slate-50` canvas, `white` card, border tipis `slate-200`).

---

## 2. Palet Warna (Tailwind CSS)

### Warna Merek & Aksi Utama
| Peran | Kelas Tailwind | Penggunaan |
| :--- | :--- | :--- |
| **Primary Brand** | `emerald-600` (hover: `emerald-700`) | Tombol CTA utama (*Beli Sekarang*, *Bayar*, *Download APK*, *Aktifkan*). |
| **Primary Soft** | `emerald-50` / `emerald-100` (teks `emerald-800`) | Badge *"Paling Populer"*, highlight kartu aktif, notifikasi sukses. |
| **Dark Surface** | `slate-950` / `slate-900` | Hero section, Footer storefront, Sidebar Panel Admin, kotak License Key. |

### Warna Netral
| Peran | Kelas Tailwind | Penggunaan |
| :--- | :--- | :--- |
| **Page Background** | `slate-50` | Latar belakang utama halaman checkout, cek pesanan, dan admin. |
| **Card Surface** | `white` | Kartu paket, form checkout, tabel admin, panel detail order. |
| **Border** | `slate-200` (subtle) / `slate-300` (input) | Pemisah kartu, tabel, dan batas input form. |
| **Text Primary** | `slate-900` | Judul, harga, teks utama. |
| **Text Secondary** | `slate-600` / `slate-500` | Deskripsi, label form, metadata timestamp. |

### Warna Semantik (Status)
| Status | Badge Background | Teks & Border | Contoh Penggunaan |
| :--- | :--- | :--- | :--- |
| **Aktif / Lunas (`paid`, `active`)** | `bg-emerald-50` | `text-emerald-700 ring-emerald-600/20` | Order lunas, lisensi aktif, email terkirim. |
| **Menunggu (`pending`)** | `bg-amber-50` | `text-amber-700 ring-amber-600/20` | Menunggu pembayaran Midtrans, belum aktivasi HP. |
| **Gagal / Blokir (`revoked`, `failed`, `refunded`)** | `bg-rose-50` | `text-rose-700 ring-rose-600/20` | Lisensi di-revoke, pembayaran gagal/refund, SMTP error. |
| **Kadaluarsa (`expired`)** | `bg-slate-100` | `text-slate-600 ring-slate-500/20` | Order atau lisensi kadaluarsa. |
| **Info / Lifetime** | `bg-sky-50` | `text-sky-700 ring-sky-600/20` | Label paket `Lifetime`, informasi rilis terbaru. |

---

## 3. Tipografi
- **Font Utama (UI & Heading):** `Inter` atau `Plus Jakarta Sans` (`font-sans`).
- **Font Monospace (Data Teknis):** `JetBrains Mono` / `ui-monospace` (`font-mono`) — **wajib** digunakan untuk:
  - License Key (`ARCM-XXXX-XXXX-XXXX`)
  - Nomor Pesanan (`ARCM-20261214-XXXXXX`)
  - `device_hash` (dipotong rapi mis. `a1b2c3...9f0e`) dan `sha256_checksum` APK.
- **Skala Teks:**
  - Hero Title: `text-3xl sm:text-5xl font-bold tracking-tight`
  - Section Title: `text-2xl sm:text-3xl font-bold tracking-tight text-slate-900`
  - Card Title / Admin Page Title: `text-lg sm:text-xl font-semibold text-slate-900`
  - Body Text: `text-sm sm:text-base text-slate-600 leading-relaxed`
  - Table Cell & Label: `text-sm` / `text-xs font-medium uppercase tracking-wider text-slate-500`

---

## 4. Komponen UI Standar

### 4.1 Tombol (Buttons)
- **Primary:** `inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition disabled:opacity-50`
- **Secondary:** `inline-flex items-center justify-center rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50 transition`
- **Danger (Revoke / Hapus):** `inline-flex items-center justify-center rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 transition`

### 4.2 Kartu (Cards)
- **Default Card:** `rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200`
- **Highlighted Pricing Card (Paling Populer):** `rounded-2xl bg-white p-6 shadow-md ring-2 ring-emerald-600 relative` dengan badge melayang di sudut atas.

### 4.3 Kotak License Key (Halaman Pesanan `/order/{access_token}`)
- Menggunakan latar gelap (`bg-slate-900 text-emerald-400 rounded-xl p-4 font-mono text-lg sm:text-xl tracking-wider`) dengan tombol **Salin Key** berbasis Alpine.js yang berubah teks menjadi **"Tersalin!"** selama 2 detik saat diklik.

### 4.4 Form Inputs
- `block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500`
- Pesan error validasi selalu tampil di bawah input dengan `mt-1.5 text-xs text-rose-600`.

### 4.5 Status Badge
- `inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset` (dipadukan dengan warna semantik di Bagian 2).

### 4.6 Ikon
- Gunakan **Heroicons (outline/solid)** inline SVG (ukuran `w-5 h-5` untuk tombol/menu, `w-6 h-6` untuk ikon fitur) agar tidak bergantung pada CDN ikon eksternal.

---

## 5. Layout & Responsivitas
- **Storefront Container:** `max-w-6xl mx-auto px-4 sm:px-6 lg:px-8`
- **Checkout & Order Status Container:** `max-w-2xl mx-auto px-4 sm:px-6 py-10` (fokus satu kolom agar nyaman di layar HP Android).
- **Admin Layout:**
  - Desktop (`lg:`): Sidebar tetap lebar `w-64` (`bg-slate-950 text-slate-300`) + area konten utama `flex-1 bg-slate-50`.
  - Mobile: Sidebar berubah menjadi *slide-over drawer* yang dikontrol Alpine.js (`x-data="{ sidebarOpen: false }"`).
  - Tabel admin wajib dibungkus `overflow-x-auto` agar tidak merusak lebar layar di perangkat kecil.

---

## 6. Interaksi Alpine.js Wajib
1. **Copy to Clipboard:** Untuk menyalin License Key (halaman pesanan & tabel admin) dan SHA-256 checksum.
2. **Polling Status Order:** Pada `/order/{access_token}` saat status `pending`, polling `fetch('/order/{access_token}/status')` tiap 3 detik; saat berubah ke `paid`, langsung reload halaman agar License Key & tombol Download APK tampil.
3. **Accordion FAQ:** Buka/tutup jawaban FAQ di halaman utama tanpa reload.
4. **Konfirmasi Aksi Destruktif:** Dialog konfirmasi sebelum **Revoke License**, **Reset Device**, atau **Hapus Rilis APK** di Panel Admin.