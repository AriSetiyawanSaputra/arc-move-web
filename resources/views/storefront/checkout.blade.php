@extends('layouts.public')

@section('title', "Checkout {$package->name} — ArcMove")
@section('meta_robots', 'noindex, nofollow')

@push('head')
    @if (config('midtrans.client_key'))
        <script src="{{ config('midtrans.snap_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    <div class="mx-auto max-w-xl px-4 py-5 sm:px-6 sm:py-10">
        <a href="{{ route('storefront.home') }}#harga" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 transition hover:text-slate-900 sm:text-sm">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Daftar Paket
        </a>

        <div class="hero-enter mt-3.5 space-y-4 sm:mt-5 sm:space-y-5">
            {{-- Package Summary Card --}}
            <div class="card !p-4 sm:!p-6" x-data="{ showFeatures: false }">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-blue-700 sm:text-xs">Ringkasan Paket</span>
                            @if ($package->badge_text)
                                <span class="{{ $package->is_lifetime ? 'badge-info' : 'badge-brand' }}">
                                    {{ $package->badge_text }}
                                </span>
                            @endif
                        </div>
                        <h1 class="mt-1 text-lg font-bold text-slate-900 sm:text-2xl">{{ $package->name }}</h1>
                        <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">
                            {{ $package->is_lifetime ? 'Akses penuh seumur hidup (sekali bayar)' : "Masa aktif {$package->duration_days} hari sejak aktivasi pertama di HP" }}
                        </p>
                    </div>
                    <a href="{{ route('storefront.home') }}#harga" class="shrink-0 text-xs font-semibold text-blue-700 hover:text-blue-800 hover:underline">
                        Ganti
                    </a>
                </div>

                @if (! empty($package->features_json))
                    <div class="mt-3">
                        <button
                            type="button"
                            @click="showFeatures = !showFeatures"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-slate-600 transition hover:text-slate-900"
                        >
                            <span x-text="showFeatures ? 'Sembunyikan detail benefit' : 'Lihat {{ count($package->features_json) }} benefit paket'"></span>
                            <svg :class="showFeatures ? 'rotate-180' : ''" class="h-3.5 w-3.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <ul
                            x-show="showFeatures"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="mt-2.5 space-y-1.5 rounded-xl bg-slate-50 p-3 text-xs text-slate-600 ring-1 ring-slate-200/80"
                        >
                            @foreach ($package->features_json as $feature)
                                <li class="flex items-start gap-2">
                                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-4 flex items-center justify-between border-t border-slate-200/80 pt-3.5">
                    <span class="text-xs font-medium text-slate-500 sm:text-sm">Total Pembayaran</span>
                    <span class="text-xl font-bold tracking-tight text-blue-600 sm:text-2xl">{{ $package->formattedPrice() }}</span>
                </div>
            </div>

            {{-- Guest Checkout Form --}}
            <div
                class="card !p-4 sm:!p-6"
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
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900 sm:text-lg">Data Pembeli</h2>
                    <span class="badge-brand">Tanpa Daftar Akun</span>
                </div>
                <p class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">
                    License Key, tautan unduh aplikasi, dan panduan lengkap dikirim otomatis ke email Anda setelah pembayaran lunas.
                </p>

                <div x-show="generalError" x-cloak class="mt-4 rounded-xl bg-rose-50 p-3.5 text-xs text-rose-700 ring-1 ring-inset ring-rose-600/20 sm:text-sm" x-text="generalError"></div>

                <form @submit.prevent="submitCheckout" class="mt-5 space-y-4">
                    <div>
                        <label for="buyer_name" class="block text-xs font-medium text-slate-700 sm:text-sm">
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
                        <label for="buyer_email" class="block text-xs font-medium text-slate-700 sm:text-sm">
                            Email Aktif <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="buyer_email"
                            type="email"
                            required
                            x-model="buyerEmail"
                            autocomplete="email"
                            inputmode="email"
                            placeholder="nama@email.com"
                            class="input-field mt-1.5"
                        >
                        <p class="mt-1 text-[11px] text-slate-500 sm:text-xs">Untuk pengiriman License Key &amp; akses halaman Cek Pesanan.</p>
                        <p x-show="fieldErrors.buyer_email" x-cloak class="input-error" x-text="fieldErrors.buyer_email?.[0]"></p>
                    </div>

                    <div>
                        <label for="buyer_whatsapp" class="block text-xs font-medium text-slate-700 sm:text-sm">
                            Nomor WhatsApp <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="buyer_whatsapp"
                            type="tel"
                            required
                            x-model="buyerWhatsapp"
                            autocomplete="tel"
                            inputmode="tel"
                            placeholder="081234567890"
                            class="input-field mt-1.5"
                        >
                        <p class="mt-1 text-[11px] text-slate-500 sm:text-xs">Untuk bantuan aktivasi dan layanan Reset Device bila ganti HP.</p>
                        <p x-show="fieldErrors.buyer_whatsapp" x-cloak class="input-error" x-text="fieldErrors.buyer_whatsapp?.[0]"></p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 ring-1 ring-slate-200">
                        <label class="flex cursor-pointer items-start gap-2.5 text-xs leading-relaxed text-slate-600 sm:text-sm">
                            <input
                                type="checkbox"
                                x-model="agreedTerms"
                                class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                            >
                            <span>
                                Saya menggunakan HP Android 8+/64-bit dan menyetujui
                                <a href="{{ route('legal.terms') }}" target="_blank" class="font-medium text-blue-700 underline">Syarat &amp; Ketentuan</a>
                                serta
                                <a href="{{ route('legal.refund') }}" target="_blank" class="font-medium text-blue-700 underline">Kebijakan Refund</a>.
                            </span>
                        </label>
                        <p x-show="fieldErrors.agreed_terms" x-cloak class="input-error" x-text="fieldErrors.agreed_terms?.[0]"></p>
                    </div>

                    <button type="submit" :disabled="submitting" class="btn-primary w-full py-3 text-sm sm:py-3.5 sm:text-base">
                        <svg x-show="submitting" x-cloak class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyiapkan Pembayaran...' : 'Bayar Sekarang — {{ $package->formattedPrice() }}'"></span>
                    </button>

                    {{-- Payment Methods & Trust Cues --}}
                    <div class="space-y-3 border-t border-slate-100 pt-4">
                        <div class="flex flex-wrap items-center justify-center gap-1.5">
                            @foreach (['QRIS', 'GoPay', 'Dana', 'ShopeePay', 'Virtual Account'] as $method)
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">{{ $method }}</span>
                            @endforeach
                        </div>
                        <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-[11px] text-slate-500">
                            <span class="inline-flex items-center gap-1">
                                <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                </svg>
                                Pembayaran Terenkripsi
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <svg class="h-3.5 w-3.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" />
                                </svg>
                                License Key Instan 24/7
                            </span>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
