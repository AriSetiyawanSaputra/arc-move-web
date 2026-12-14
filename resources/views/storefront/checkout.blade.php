@extends('layouts.public')

@section('title', "Checkout {$package->name} — ArcMove")
@section('meta_robots', 'noindex, nofollow')

@push('head')
    @if (config('midtrans.client_key'))
        <script src="{{ config('midtrans.snap_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-6 sm:px-6 sm:py-10">
        <a href="{{ route('storefront.home') }}#harga" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition hover:text-slate-900">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Daftar Paket
        </a>

        <div class="hero-enter mt-4 space-y-5 sm:mt-5 sm:space-y-6">
            {{-- Package Summary Card --}}
            <div class="card">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-blue-700">Ringkasan Paket</span>
                        <h1 class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ $package->name }}</h1>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $package->is_lifetime ? 'Akses penuh seumur hidup (sekali bayar)' : "Masa aktif {$package->duration_days} hari sejak aktivasi pertama di perangkat" }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-slate-500">Total Pembayaran</p>
                        <p class="mt-0.5 text-2xl font-bold tracking-tight text-blue-600">{{ $package->formattedPrice() }}</p>
                    </div>
                </div>
            </div>

            {{-- Guest Checkout Form --}}
            <div
                class="card"
                x-data="{
                    packageId: {{ (int) $package->id }},
                    buyerName: '',
                    buyerEmail: '',
                    buyerWhatsapp: '',
                    agreedTerms: false,
                    submitting: false,
                    generalError: '',
                    fieldErrors: {},
                    async submitCheckout() {
                        this.submitting = true;
                        this.generalError = '';
                        this.fieldErrors = {};

                        try {
                            const response = await fetch('{{ route('checkout.store') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                },
                                body: JSON.stringify({
                                    package_id: this.packageId,
                                    buyer_name: this.buyerName,
                                    buyer_email: this.buyerEmail,
                                    buyer_whatsapp: this.buyerWhatsapp,
                                    agreed_terms: this.agreedTerms ? 1 : 0,
                                }),
                            });

                            const data = await response.json();

                            if (!response.ok) {
                                if (response.status === 422 && data.errors) {
                                    this.fieldErrors = data.errors;
                                } else {
                                    this.generalError = data.message || 'Gagal memproses checkout. Silakan coba kembali.';
                                }
                                this.submitting = false;
                                return;
                            }

                            const redirectUrl = data.redirect_url;

                            if (window.snap && data.snap_token) {
                                window.snap.pay(data.snap_token, {
                                    onSuccess: () => { window.location.href = redirectUrl; },
                                    onPending: () => { window.location.href = redirectUrl; },
                                    onError: () => { window.location.href = redirectUrl; },
                                    onClose: () => { window.location.href = redirectUrl; },
                                });
                            } else {
                                window.location.href = redirectUrl;
                            }
                        } catch {
                            this.generalError = 'Terjadi gangguan koneksi jaringan. Silakan coba kembali.';
                            this.submitting = false;
                        }
                    }
                }"
            >
                <h2 class="text-lg font-semibold text-slate-900">Data Pembeli (Guest Checkout)</h2>
                <p class="mt-1 text-sm text-slate-600">
                    License Key dan tautan unduhan APK akan dikirim langsung ke email Anda segera setelah pembayaran terkonfirmasi.
                </p>

                <div x-show="generalError" x-cloak class="mt-4 rounded-xl bg-rose-50 p-4 text-sm text-rose-700 ring-1 ring-inset ring-rose-600/20" x-text="generalError"></div>

                <form @submit.prevent="submitCheckout" class="mt-6 space-y-5">
                    <div>
                        <label for="buyer_name" class="block text-sm font-medium text-slate-700">
                            Nama Pembeli <span class="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <input
                            id="buyer_name"
                            type="text"
                            x-model="buyerName"
                            autocomplete="name"
                            placeholder="Nama lengkap Anda"
                            class="input-field mt-1.5"
                        >
                        <p x-show="fieldErrors.buyer_name" x-cloak class="input-error" x-text="fieldErrors.buyer_name?.[0]"></p>
                    </div>

                    <div>
                        <label for="buyer_email" class="block text-sm font-medium text-slate-700">
                            Email Aktif <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="buyer_email"
                            type="email"
                            required
                            x-model="buyerEmail"
                            autocomplete="email"
                            placeholder="nama@email.com"
                            class="input-field mt-1.5"
                        >
                        <p class="mt-1 text-xs text-slate-500">Digunakan untuk pengiriman License Key &amp; akses halaman Cek Pesanan.</p>
                        <p x-show="fieldErrors.buyer_email" x-cloak class="input-error" x-text="fieldErrors.buyer_email?.[0]"></p>
                    </div>

                    <div>
                        <label for="buyer_whatsapp" class="block text-sm font-medium text-slate-700">
                            Nomor WhatsApp <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="buyer_whatsapp"
                            type="tel"
                            required
                            x-model="buyerWhatsapp"
                            autocomplete="tel"
                            placeholder="081234567890"
                            class="input-field mt-1.5"
                        >
                        <p class="mt-1 text-xs text-slate-500">Digunakan untuk verifikasi bantuan teknis dan layanan Reset Device.</p>
                        <p x-show="fieldErrors.buyer_whatsapp" x-cloak class="input-error" x-text="fieldErrors.buyer_whatsapp?.[0]"></p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                        <label class="flex items-start gap-3 text-sm text-slate-600">
                            <input
                                type="checkbox"
                                x-model="agreedTerms"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                            >
                            <span>
                                Saya telah memastikan perangkat saya menggunakan Android ARM64 dan menyetujui
                                <a href="{{ route('legal.terms') }}" target="_blank" class="font-medium text-blue-700 underline">Syarat &amp; Ketentuan</a>
                                serta
                                <a href="{{ route('legal.refund') }}" target="_blank" class="font-medium text-blue-700 underline">Kebijakan Refund</a>.
                            </span>
                        </label>
                        <p x-show="fieldErrors.agreed_terms" x-cloak class="input-error" x-text="fieldErrors.agreed_terms?.[0]"></p>
                    </div>

                    <button type="submit" :disabled="submitting" class="btn-primary w-full py-3.5 text-base">
                        <svg x-show="submitting" x-cloak class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyiapkan Sesi Pembayaran...' : 'Bayar Sekarang — {{ $package->formattedPrice() }}'"></span>
                    </button>

                    <p class="text-center text-xs text-slate-500">
                        Pembayaran terenkripsi &amp; otomatis (QRIS, GoPay, Dana, ShopeePay, Virtual Account).
                    </p>
                </form>
            </div>
        </div>
    </div>
@endsection
