<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'ArcMove — Aplikasi Analisis Papan Catur & Pelatih Evaluasi Langkah Berbasis Engine Stockfish')</title>
    <meta name="description" content="@yield('meta_description', 'Aplikasi Analisis Papan Catur & Pelatih Evaluasi Langkah Berbasis Engine Stockfish untuk Android ARM64. Ringan, tanpa root, dukungan offline 48 jam, dan aktivasi instan.')">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased">
    @php
        $supportEmail = $appConfig?->support_email ?? config('arcmove.support_email', 'support@arcmove.web.id');
        $supportWhatsappRaw = $appConfig?->support_whatsapp ?? config('arcmove.support_whatsapp', '6281234567890');
        $supportWhatsappDigits = preg_replace('/[^0-9]/', '', (string) $supportWhatsappRaw) ?: '6281234567890';
    @endphp

    {{-- Navbar --}}
    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur-sm" x-data="{ mobileMenuOpen: false }">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('storefront.home') }}" class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-950 text-emerald-400 shadow-xs">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5 10.5 6.75m0 0L14.25 10.5m-3.75-3.75v10.5m6-10.5 3.75 3.75m0 0-3.75 3.75m3.75-3.75H10.5" />
                    </svg>
                </span>
                <span class="text-lg font-bold tracking-tight text-slate-900">
                    Arc<span class="text-emerald-600">Move</span>
                </span>
            </a>

            <nav class="hidden items-center gap-7 text-sm font-medium text-slate-600 md:flex">
                <a href="{{ route('storefront.home') }}#fitur" class="transition hover:text-slate-900">Fitur</a>
                <a href="{{ route('storefront.home') }}#harga" class="transition hover:text-slate-900">Harga</a>
                <a href="{{ route('storefront.home') }}#cara-aktivasi" class="transition hover:text-slate-900">Cara Aktivasi</a>
                <a href="{{ route('storefront.home') }}#faq" class="transition hover:text-slate-900">FAQ</a>
            </nav>

            <div class="hidden items-center gap-3 md:flex">
                <a href="{{ route('order.lookup.show') }}" class="btn-secondary">
                    Cek Pesanan
                </a>
                <a href="{{ route('storefront.home') }}#harga" class="btn-primary py-2.5">
                    Beli Sekarang
                </a>
            </div>

            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                class="inline-flex items-center justify-center rounded-xl p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 md:hidden"
                aria-label="Toggle navigasi"
            >
                <svg x-show="!mobileMenuOpen" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
                <svg x-show="mobileMenuOpen" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Mobile Nav Drawer --}}
        <div x-show="mobileMenuOpen" x-cloak class="border-t border-slate-200 bg-white px-4 py-4 md:hidden">
            <div class="flex flex-col space-y-2 text-sm font-medium text-slate-700">
                <a href="{{ route('storefront.home') }}#fitur" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 hover:bg-slate-100">Fitur</a>
                <a href="{{ route('storefront.home') }}#harga" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 hover:bg-slate-100">Harga</a>
                <a href="{{ route('storefront.home') }}#cara-aktivasi" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 hover:bg-slate-100">Cara Aktivasi</a>
                <a href="{{ route('storefront.home') }}#faq" @click="mobileMenuOpen = false" class="rounded-lg px-3 py-2 hover:bg-slate-100">FAQ</a>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-200 pt-4">
                <a href="{{ route('order.lookup.show') }}" class="btn-secondary w-full text-center">Cek Pesanan</a>
                <a href="{{ route('storefront.home') }}#harga" @click="mobileMenuOpen = false" class="btn-primary w-full py-2.5 text-center">Beli Sekarang</a>
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Official Footer (Midtrans Compliance) --}}
    <footer class="border-t border-slate-800 bg-slate-950 text-slate-300">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-10 md:grid-cols-3">
                <div>
                    <a href="{{ route('storefront.home') }}" class="inline-flex items-center gap-2 text-lg font-bold tracking-tight text-white">
                        Arc<span class="text-emerald-400">Move</span>
                    </a>
                    <p class="mt-3 text-sm leading-relaxed text-slate-400">
                        Aplikasi Analisis Papan Catur &amp; Pelatih Evaluasi Langkah Berbasis Engine Stockfish untuk Android ARM64.
                    </p>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Layanan &amp; Legal</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li><a href="{{ route('order.lookup.show') }}" class="transition hover:text-white">Cek Pesanan &amp; Unduh APK</a></li>
                        <li><a href="{{ route('legal.terms') }}" class="transition hover:text-white">Syarat &amp; Ketentuan</a></li>
                        <li><a href="{{ route('legal.privacy') }}" class="transition hover:text-white">Kebijakan Privasi</a></li>
                        <li><a href="{{ route('legal.refund') }}" class="transition hover:text-white">Kebijakan Refund</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dukungan Resmi</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                            <a href="mailto:{{ $supportEmail }}" class="transition hover:text-white">{{ $supportEmail }}</a>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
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
                <p>&copy; {{ date('Y') }} ArcMove Platform (`arcmove.web.id`). Seluruh hak cipta dilindungi.</p>
                <p>Pembayaran aman diproses melalui Midtrans Payment Gateway.</p>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
