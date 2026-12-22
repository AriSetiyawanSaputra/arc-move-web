@extends('layouts.public')

@section('title', 'Kebijakan Privasi — ArcMove')
@section('meta_description', 'Kebijakan Privasi ArcMove terkait pengelolaan data transaksi, email, WhatsApp, serta hash perangkat Android dan Windows secara aman.')

@section('content')
    @php
        $supportEmail = $appConfig?->support_email ?? config('arcmove.support_email');
        $supportWhatsappDigits = preg_replace('/[^0-9]/', '', (string) ($appConfig?->support_whatsapp ?? config('arcmove.support_whatsapp')));
    @endphp

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="card space-y-6">
            <div class="border-b border-slate-200 pb-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Dokumen Legal</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Kebijakan Privasi</h1>
                <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: 22 Desember 2026 &bull; arcmove.web.id</p>
            </div>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">1. Data yang Kami Kumpulkan</h2>
                <p>Saat Anda melakukan pembelian dan mengaktifkan aplikasi ArcMove (Android maupun Windows), kami hanya mengumpulkan data minimal yang diperlukan untuk operasional layanan:</p>
                <ul class="list-disc space-y-1.5 pl-5">
                    <li><strong>Data Transaksi:</strong> Nama (opsional), alamat <strong>Email</strong>, dan nomor <strong>WhatsApp</strong> untuk pengiriman License Key, fitur Cek Pesanan, dan verifikasi layanan Reset Device.</li>
                    <li><strong>Data Aktivasi Perangkat:</strong> Nilai hash satu arah (<strong>SHA-256 `device_hash`</strong>), model perangkat Android atau PC Windows, serta versi aplikasi untuk menegakkan kebijakan lisensi 1 Android + 1 Windows dan keamanan sesi.</li>
                    <li><strong>Data Pembayaran:</strong> Seluruh detail instrumen pembayaran diproses langsung oleh penyedia layanan pembayaran terenkripsi; kami tidak pernah menyimpan nomor kartu, PIN, atau kredensial e-Wallet Anda.</li>
                </ul>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">2. Penggunaan &amp; Perlindungan Data</h2>
                <p>
                    Data Anda digunakan secara eksklusif untuk memproses pesanan, mengirimkan License Key, memverifikasi keabsahan lisensi aplikasi, dan memberikan dukungan teknis. Kami tidak pernah menjual atau membagikan data pribadi Anda kepada pihak ketiga untuk keperluan pemasaran.
                </p>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">3. Permintaan Penghapusan &amp; Pertanyaan Privasi</h2>
                <p>
                    Jika Anda memiliki pertanyaan mengenai data pribadi atau ingin meminta pembaruan/penghapusan data, hubungi kami melalui Email <a href="mailto:{{ $supportEmail }}" class="font-medium text-blue-700 underline">{{ $supportEmail }}</a> atau WhatsApp <a href="https://wa.me/{{ $supportWhatsappDigits }}" target="_blank" rel="noopener noreferrer" class="font-medium text-blue-700 underline">+{{ $supportWhatsappDigits }}</a>.
                </p>
            </section>
        </div>
    </div>
@endsection
