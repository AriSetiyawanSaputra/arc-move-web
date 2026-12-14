@extends('layouts.public')

@section('title', 'Syarat & Ketentuan — ArcMove')

@section('content')
    @php
        $supportEmail = $appConfig?->support_email ?? config('arcmove.support_email');
        $supportWhatsappDigits = preg_replace('/[^0-9]/', '', (string) ($appConfig?->support_whatsapp ?? config('arcmove.support_whatsapp')));
    @endphp

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="card space-y-6">
            <div class="border-b border-slate-200 pb-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Dokumen Legal</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Syarat &amp; Ketentuan</h1>
                <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: 14 Desember 2026 &bull; Berlaku untuk platform arcmove.web.id</p>
            </div>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">1. Ruang Lingkup Produk</h2>
                <p>
                    ArcMove adalah <strong>Aplikasi Analisis Papan Catur &amp; Pelatih Evaluasi Langkah Berbasis Engine Stockfish untuk Android</strong> (arsitektur ARM64, tanpa root). Seluruh lisensi yang dijual melalui situs resmi <span class="font-mono text-xs text-slate-800">arcmove.web.id</span> berupa kode lisensi digital (<em>License Key</em>) beserta akses unduhan file instalasi APK resmi.
                </p>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">2. Kebijakan Lisensi 1 Perangkat &amp; Reset Device</h2>
                <ul class="list-disc space-y-1.5 pl-5">
                    <li>Setiap 1 License Key hanya dapat diaktifkan dan digunakan pada <strong>1 perangkat Android</strong> pada satu waktu.</li>
                    <li>Masa aktif paket berdurasi (misalnya 30 Hari atau 90 Hari) mulai dihitung sejak aktivasi pertama kali di perangkat Android pembeli.</li>
                    <li>Apabila pembeli berganti perangkat, pembeli dapat mengajukan permintaan <strong>Reset Device</strong> secara gratis melalui WhatsApp atau Email dukungan resmi dengan menyertakan Nomor Pesanan.</li>
                    <li>Dilarang memperjualbelikan ulang, membagikan License Key secara publik, atau melakukan upaya rekayasa balik terhadap mekanisme verifikasi lisensi. Pelanggaran dapat mengakibatkan pencabutan lisensi (<em>revoke</em>).</li>
                </ul>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">3. Pembayaran &amp; Pengiriman Digital</h2>
                <p>
                    Pembayaran diproses secara otomatis melalui Midtrans Payment Gateway. License Key dan tautan unduhan APK diterbitkan segera setelah sistem menerima konfirmasi pelunasan resmi dari Midtrans, baik di halaman status pesanan maupun melalui email pembeli.
                </p>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">4. Kontak Dukungan Resmi</h2>
                <p>
                    Untuk pertanyaan terkait syarat layanan atau bantuan teknis, silakan hubungi kami melalui Email <a href="mailto:{{ $supportEmail }}" class="font-medium text-emerald-700 underline">{{ $supportEmail }}</a> atau WhatsApp <a href="https://wa.me/{{ $supportWhatsappDigits }}" target="_blank" rel="noopener noreferrer" class="font-medium text-emerald-700 underline">+{{ $supportWhatsappDigits }}</a>.
                </p>
            </section>
        </div>
    </div>
@endsection
