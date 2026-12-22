@extends('layouts.public')

@section('title', 'Kebijakan Refund — ArcMove')
@section('meta_description', 'Kebijakan Refund dan penanganan kendala transaksi produk lisensi digital instan ArcMove untuk Android dan Windows Desktop.')

@section('content')
    @php
        $supportEmail = $appConfig?->support_email ?? config('arcmove.support_email');
        $supportWhatsappDigits = preg_replace('/[^0-9]/', '', (string) ($appConfig?->support_whatsapp ?? config('arcmove.support_whatsapp')));
    @endphp

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="card space-y-6">
            <div class="border-b border-slate-200 pb-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Dokumen Legal</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Kebijakan Refund</h1>
                <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: 22 Desember 2026 &bull; arcmove.web.id</p>
            </div>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">1. Sifat Produk Lisensi Digital Instan</h2>
                <p>
                    ArcMove didistribusikan sebagai produk perangkat lunak digital dengan pengiriman <strong>License Key</strong>, akses unduhan aplikasi (Android &amp; Windows), dan Panduan Penggunaan PDF secara otomatis segera setelah pembayaran terkonfirmasi. Karena sifat lisensi digital yang langsung dapat digunakan, seluruh transaksi yang telah berstatus lunas dan menerbitkan License Key bersifat <strong>final dan tidak dapat dibatalkan / non-refundable</strong>.
                </p>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">2. Pengecualian &amp; Penanganan Kendala Teknis</h2>
                <ul class="list-disc space-y-1.5 pl-5">
                    <li>Pastikan perangkat Anda memenuhi spesifikasi minimum (<strong>Android 8.0+ 64-bit</strong> dan/atau <strong>Windows 10/11 64-bit</strong>) sebelum melakukan pembelian.</li>
                    <li>Apabila terjadi pembayaran ganda (<em>double payment</em>) pada pesanan yang sama atau gangguan sistem yang menyebabkan License Key gagal diterbitkan setelah dana terpotong, silakan hubungi dukungan kami maksimal 3×24 jam dengan melampirkan bukti pembayaran untuk verifikasi dan pengembalian dana atau penerbitan lisensi manual.</li>
                    <li>Setiap transaksi yang diproses <em>refund</em> atau <em>chargeback</em> melalui penyedia layanan pembayaran akan secara otomatis mencabut (<em>revoke</em>) License Key terkait pada slot Android maupun Windows sehingga tidak lagi dapat digunakan.</li>
                </ul>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">3. Hubungi Tim Dukungan</h2>
                <p>
                    Untuk bantuan kendala pembayaran atau pengajuan verifikasi transaksi, hubungi kami melalui Email <a href="mailto:{{ $supportEmail }}" class="font-medium text-blue-700 underline">{{ $supportEmail }}</a> atau WhatsApp <a href="https://wa.me/{{ $supportWhatsappDigits }}" target="_blank" rel="noopener noreferrer" class="font-medium text-blue-700 underline">+{{ $supportWhatsappDigits }}</a>.
                </p>
            </section>
        </div>
    </div>
@endsection
