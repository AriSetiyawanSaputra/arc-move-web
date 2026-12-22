@extends('layouts.public')

@section('title', 'Syarat & Ketentuan — ArcMove')
@section('meta_description', 'Syarat dan Ketentuan resmi layanan lisensi digital ArcMove untuk Android dan Windows Desktop (1 License Key = 1 Android + 1 Windows), masa aktif, dan Reset Device.')

@section('content')
    @php
        $supportEmail = $appConfig?->support_email ?? config('arcmove.support_email');
        $supportWhatsappDigits = preg_replace('/[^0-9]/', '', (string) ($appConfig?->support_whatsapp ?? config('arcmove.support_whatsapp')));
    @endphp

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="card space-y-6">
            <div class="border-b border-slate-200 pb-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Dokumen Legal</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Syarat &amp; Ketentuan</h1>
                <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: 22 Desember 2026 &bull; Berlaku untuk platform arcmove.web.id</p>
            </div>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">1. Ruang Lingkup Produk</h2>
                <p>
                    ArcMove adalah <strong>Aplikasi Analisis Papan Catur Instan dengan 3 Panah Langkah Terbaik</strong> untuk Android (arsitektur ARM64, tanpa root) serta <strong>Windows Desktop</strong> (Windows 10/11 64-bit). Seluruh lisensi yang dijual melalui situs resmi <span class="font-mono text-xs text-slate-800">arcmove.web.id</span> berupa kode lisensi digital (<em>License Key</em>) beserta akses unduhan file instalasi resmi (Android <span class="font-mono text-xs text-slate-800">.apk</span> dan Windows <span class="font-mono text-xs text-slate-800">.exe</span>) serta file <strong>Panduan &amp; Aturan Penggunaan (PDF)</strong>.
                </p>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">2. Kebijakan Lisensi (1 Android + 1 Windows), Masa Aktif &amp; Reset Device</h2>
                <ul class="list-disc space-y-1.5 pl-5">
                    <li>Setiap <strong>1 License Key berlaku untuk 1 perangkat Android + 1 PC Windows</strong> secara bersamaan (masing-masing platform memiliki 1 slot perangkat terikat).</li>
                    <li>Masa aktif paket berdurasi (seperti 7 Hari, 30 Hari, atau 90 Hari) mulai dihitung sejak <strong>aktivasi pertama kali di salah satu platform</strong> (Android maupun Windows) dan menggunakan tanggal kedaluwarsa yang sama untuk kedua slot. Aktivasi di platform kedua pada hari berikutnya mengikuti sisa masa aktif lisensi yang berjalan.</li>
                    <li>Setelah aktivasi berhasil, lisensi dapat digunakan secara <em>offline</em> hingga <strong>48 jam</strong> sebelum memerlukan verifikasi ulang singkat melalui koneksi internet.</li>
                    <li>Apabila pembeli berganti HP Android atau PC Windows, pembeli dapat mengajukan permintaan <strong>Reset Device</strong> secara gratis melalui WhatsApp atau Email dukungan resmi dengan menyertakan Nomor Pesanan dan License Key. Reset dapat dilakukan terpisah untuk slot Android saja, slot Windows saja, atau keduanya tanpa mengurangi sisa masa aktif.</li>
                    <li>Pembeli disarankan membaca dan mematuhi <strong>Panduan &amp; Aturan Penggunaan (PDF)</strong> yang tersedia di halaman pesanan setelah pembayaran lunas.</li>
                    <li>Dilarang memperjualbelikan ulang, membagikan License Key secara publik, atau melakukan upaya rekayasa balik terhadap mekanisme verifikasi lisensi. Pelanggaran dapat mengakibatkan pencabutan lisensi (<em>revoke</em>) pada seluruh slot perangkat.</li>
                </ul>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">3. Pembayaran, Pengiriman Digital &amp; Akses Pesanan</h2>
                <p>
                    Pembayaran diproses secara otomatis melalui penyedia layanan pembayaran resmi. License Key, tautan unduhan aplikasi (Android &amp; Windows), dan Panduan Penggunaan (PDF) diterbitkan segera setelah sistem menerima konfirmasi pelunasan resmi, baik di halaman status pesanan maupun melalui email pembeli. Pembeli dapat mengakses kembali pesanan dan mengunduh pembaruan aplikasi kapan saja melalui halaman <strong>Cek Pesanan</strong> menggunakan Nomor Pesanan atau License Key beserta Email pembeli.
                </p>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">4. Kontak Dukungan Resmi</h2>
                <p>
                    Untuk pertanyaan terkait syarat layanan atau bantuan teknis, silakan hubungi kami melalui Email <a href="mailto:{{ $supportEmail }}" class="font-medium text-blue-700 underline">{{ $supportEmail }}</a> atau WhatsApp <a href="https://wa.me/{{ $supportWhatsappDigits }}" target="_blank" rel="noopener noreferrer" class="font-medium text-blue-700 underline">+{{ $supportWhatsappDigits }}</a>.
                </p>
            </section>
        </div>
    </div>
@endsection
