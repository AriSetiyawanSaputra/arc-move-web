<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'ArcMove — Aplikasi Analisis Papan Catur Instan untuk Android & Windows')</title>
    <meta name="description" content="@yield('meta_description', 'Aplikasi Analisis Papan Catur Instan dengan 3 Panah Langkah Terbaik untuk Android & Windows Desktop. 1 License Key berlaku untuk 1 Android + 1 Windows, dukungan offline 48 jam, dan aktivasi instan.')">
    <meta name="robots" content="@yield('meta_robots', 'index, follow')">
    <meta name="theme-color" content="#0F172A">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/arcmove-logo.png') }}">

    {{-- OpenGraph & Twitter Metadata --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="ArcMove">
    <meta property="og:title" content="@yield('title', 'ArcMove — Aplikasi Analisis Papan Catur Instan untuk Android & Windows')">
    <meta property="og:description" content="@yield('meta_description', 'Aplikasi Analisis Papan Catur Instan dengan 3 Panah Langkah Terbaik untuk Android & Windows Desktop. 1 License Key berlaku untuk 1 Android + 1 Windows, dukungan offline 48 jam, dan aktivasi instan.')">
    <meta property="og:image" content="{{ asset('images/arcmove-logo.png') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="@yield('title', 'ArcMove — Aplikasi Analisis Papan Catur Instan untuk Android & Windows')">
    <meta name="twitter:description" content="@yield('meta_description', 'Aplikasi Analisis Papan Catur Instan dengan 3 Panah Langkah Terbaik untuk Android & Windows Desktop. 1 License Key berlaku untuk 1 Android + 1 Windows, dukungan offline 48 jam, dan aktivasi instan.')">
    <meta name="twitter:image" content="{{ asset('images/arcmove-logo.png') }}">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen flex flex-col overflow-x-clip bg-slate-50 text-slate-900 antialiased">
    @php
        $supportEmail = $appConfig?->support_email ?? config('arcmove.support_email', 'support@arcmove.web.id');
        $supportWhatsappRaw = $appConfig?->support_whatsapp ?? config('arcmove.support_whatsapp', '6281234567890');
        $supportWhatsappDigits = preg_replace('/[^0-9]/', '', (string) $supportWhatsappRaw) ?: '6281234567890';
    @endphp

    {{-- Navbar --}}
    <header class="sticky top-0 z-40 border-b border-slate-800 bg-slate-900" x-data="{ mobileMenuOpen: false }">
        <div class="mx-auto flex h-14 max-w-6xl items-center justify-between px-4 sm:h-15 sm:px-6 lg:px-8">
            <a href="{{ route('storefront.home') }}" class="flex items-center gap-2">
                <img
                    src="{{ asset('images/arcmove-logo.png') }}"
                    alt="Logo ArcMove"
                    class="h-8 w-8 rounded-lg object-cover shadow-xs ring-1 ring-white/15 sm:rounded-xl"
                >
                <span class="text-base font-bold tracking-tight text-[#F8FAFC] sm:text-lg">
                    Arc<span class="text-blue-500">Move</span>
                </span>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium text-slate-300 md:flex">
                <a href="{{ route('storefront.home') }}#fitur" class="transition hover:text-white">Fitur</a>
                <a href="{{ route('storefront.home') }}#harga" class="transition hover:text-white">Harga</a>
                <a href="{{ route('storefront.home') }}#cara-aktivasi" class="transition hover:text-white">Cara Aktivasi</a>
                <a href="{{ route('storefront.home') }}#faq" class="transition hover:text-white">FAQ</a>
            </nav>

            <div class="hidden items-center gap-2.5 md:flex">
                <a href="{{ route('order.lookup.show') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-700 bg-slate-800/50 px-3.5 py-2 text-xs font-semibold text-slate-200 transition hover:bg-slate-800 hover:text-white sm:text-sm">
                    Cek Pesanan
                </a>
                <a href="{{ route('storefront.home') }}#harga" class="inline-flex items-center justify-center rounded-xl bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#1D4ED8] sm:text-sm">
                    Beli Sekarang
                </a>
            </div>

            <div class="flex items-center gap-2 md:hidden">
                <a href="{{ route('storefront.home') }}#harga" class="inline-flex items-center justify-center rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#1D4ED8]">
                    Beli
                </a>
                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    aria-label="Toggle navigasi"
                >
                    <svg x-show="!mobileMenuOpen" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <svg x-show="mobileMenuOpen" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Nav Drawer --}}
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="border-t border-slate-800 bg-slate-900 px-4 py-3.5 shadow-xl md:hidden"
        >
            <div class="flex flex-col space-y-1 text-sm font-medium text-slate-300">
                <a href="{{ route('storefront.home') }}#fitur" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2.5 transition hover:bg-slate-800 hover:text-white">Fitur</a>
                <a href="{{ route('storefront.home') }}#harga" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2.5 transition hover:bg-slate-800 hover:text-white">Harga</a>
                <a href="{{ route('storefront.home') }}#cara-aktivasi" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2.5 transition hover:bg-slate-800 hover:text-white">Cara Aktivasi</a>
                <a href="{{ route('storefront.home') }}#faq" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2.5 transition hover:bg-slate-800 hover:text-white">FAQ</a>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2.5 border-t border-slate-800 pt-3">
                <a href="{{ route('order.lookup.show') }}" @click="mobileMenuOpen = false" class="inline-flex w-full items-center justify-center rounded-xl border border-slate-700 bg-slate-800/50 py-2 text-center text-xs font-semibold text-slate-200 transition hover:bg-slate-800 hover:text-white">Cek Pesanan</a>
                <a href="{{ route('storefront.home') }}#harga" @click="mobileMenuOpen = false" class="inline-flex w-full items-center justify-center rounded-xl bg-[#2563EB] py-2 text-center text-xs font-semibold text-white shadow-xs transition hover:bg-[#1D4ED8]">Beli Sekarang</a>
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Official Footer (Midtrans Compliance) --}}
    <footer class="border-t border-slate-800 bg-slate-900 text-slate-300">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-10 md:grid-cols-3">
                <div>
                    <a href="{{ route('storefront.home') }}" class="inline-flex items-center gap-2.5 text-lg font-bold tracking-tight text-white">
                        <img
                            src="{{ asset('images/arcmove-logo.png') }}"
                            alt="Logo ArcMove"
                            class="h-9 w-9 rounded-xl object-cover ring-1 ring-white/15"
                        >
                        <span>Arc<span class="text-blue-500">Move</span></span>
                    </a>
                    <p class="mt-3 text-sm leading-relaxed text-slate-400">
                        Aplikasi Analisis Papan Catur Instan dengan 3 Panah Langkah Terbaik untuk Android &amp; Windows Desktop.
                    </p>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Layanan &amp; Legal</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li><a href="{{ route('order.lookup.show') }}" class="transition hover:text-white">Cek Pesanan &amp; Unduh Aplikasi</a></li>
                        <li><a href="{{ route('legal.terms') }}" class="transition hover:text-white">Syarat &amp; Ketentuan</a></li>
                        <li><a href="{{ route('legal.privacy') }}" class="transition hover:text-white">Kebijakan Privasi</a></li>
                        <li><a href="{{ route('legal.refund') }}" class="transition hover:text-white">Kebijakan Refund</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dukungan Resmi</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-sky-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                            <a href="mailto:{{ $supportEmail }}" class="transition hover:text-white">{{ $supportEmail }}</a>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-sky-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                            </svg>
                            <a href="https://wa.me/{{ $supportWhatsappDigits }}" target="_blank" rel="noopener noreferrer" class="transition hover:text-white">
                                WhatsApp: +{{ $supportWhatsappDigits }}
                            </a>
                        </li>
                    </ul>
                    <p class="mt-3 text-xs text-slate-500">
                        Layanan Reset Device &amp; bantuan aktivasi tersedia melalui WhatsApp dan Email resmi di atas.
                    </p>
                </div>
            </div>

            <div class="mt-10 flex flex-col items-center justify-between gap-4 border-t border-slate-800 pt-6 text-xs text-slate-500 sm:flex-row">
                <p>&copy; {{ date('Y') }} ArcMove Platform (arcmove.web.id). Seluruh hak cipta dilindungi.</p>
                <p>Pembayaran aman diproses secara otomatis &amp; terenkripsi.</p>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
