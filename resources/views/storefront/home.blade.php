@extends('layouts.public')

@section('title', 'ArcMove — Aplikasi Analisis Papan Catur Instan untuk Android & Windows')
@section('meta_description', 'Aplikasi Analisis Papan Catur Instan dengan 3 Panah Langkah Terbaik untuk Android & Windows Desktop. 1 License Key berlaku untuk 1 Android + 1 Windows, dukungan offline 48 jam, dan aktivasi instan.')

@push('head')
    @php
        $minPriceIdr = $packages->min('price_idr');
        $structuredData = [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => 'ArcMove',
            'applicationCategory' => 'UtilitiesApplication',
            'operatingSystem' => 'Android, Windows',
            'description' => 'Aplikasi Analisis Papan Catur Instan dengan 3 Panah Langkah Terbaik untuk Android dan Windows Desktop.',
            'url' => route('storefront.home'),
            'image' => asset('images/arcmove-logo.png'),
        ];

        if ($minPriceIdr !== null) {
            $structuredData['offers'] = [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'IDR',
                'lowPrice' => (int) $minPriceIdr,
                'highPrice' => (int) $packages->max('price_idr'),
                'offerCount' => $packages->count(),
            ];
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    {{-- Hero Section --}}
    <section class="relative overflow-hidden bg-slate-900 font-sans text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
            <div class="grid items-center gap-8 sm:gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-7">
                    <span class="hero-enter inline-flex items-center gap-2 rounded-full bg-sky-400/10 px-3 py-1 text-[11px] font-semibold text-sky-400 ring-1 ring-inset ring-sky-400/30 sm:px-3.5 sm:text-xs">
                        <span class="h-1.5 w-1.5 rounded-full bg-sky-400"></span>
                        ArcMove &bull; Tersedia untuk Android &amp; Windows
                    </span>

                    <h1 class="hero-enter hero-delay-1 mt-3.5 font-sans text-[1.65rem] font-bold leading-[1.2] tracking-tight text-white sm:mt-5 sm:text-4xl lg:text-5xl">
                        Analisis Papan Catur Instan dengan 3 Panah Langkah Terbaik
                    </h1>

                    <p class="hero-enter hero-delay-2 mt-3.5 font-sans text-sm leading-relaxed text-slate-300 sm:mt-5 sm:text-lg">
                        Lihat <strong class="text-white">3 rekomendasi langkah terbaik beserta akurasi kemenangan</strong> langsung di layar Android atau Desktop. Ringan dan aktivasi mudah.
                    </p>

                    <div class="hero-enter hero-delay-3 mt-5 grid grid-cols-2 gap-2.5 sm:mt-8 sm:flex sm:flex-row sm:gap-3">
                        <a href="#harga" class="btn-primary px-4 py-2.5 text-sm sm:px-6 sm:py-3.5 sm:text-base">
                            Pilih Paket
                            <svg class="h-4 w-4 shrink-0 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                        <a href="{{ route('order.lookup.show') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-semibold text-slate-100 ring-1 ring-inset ring-slate-700 transition hover:bg-slate-700 hover:text-white sm:px-6 sm:py-3.5 sm:text-base">
                            Cek Pesanan
                        </a>
                    </div>
                </div>

                {{-- Visual Chessboard + 3 Arrows Preview Card --}}
                <div class="hero-enter hero-delay-2 lg:col-span-5">
                    <div class="mx-auto max-w-[340px] rounded-2xl border border-blue-500/20 bg-slate-900/90 p-3.5 shadow-2xl sm:max-w-sm sm:p-5">
                        {{-- Card Header --}}
                        <div class="mb-3.5 flex items-center justify-between gap-2">
                            <div class="inline-flex items-center gap-2 text-xs font-semibold text-slate-200">
                                <span class="relative flex h-2.5 w-2.5">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                </span>
                                <span>Analisis Real-Time</span>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-sky-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-sky-300 ring-1 ring-inset ring-sky-400/30">
                                2 Mode &bull; Auto &amp; 1-Ketuk
                            </span>
                        </div>

                        {{-- Inline 8x8 Realistic Vector Chessboard SVG --}}
                        <div class="overflow-hidden rounded-xl shadow-inner ring-1 ring-white/15">
                            <svg
                                viewBox="0 0 336 336"
                                class="block h-auto w-full select-none"
                                role="img"
                                aria-label="Ilustrasi papan catur ArcMove dengan 3 panah rekomendasi langkah terbaik"
                            >
                                <defs>
                                    {{-- Board Frame & Wood Gradients --}}
                                    <linearGradient id="board-frame-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#5C3D28" />
                                        <stop offset="50%" stop-color="#3E2718" />
                                        <stop offset="100%" stop-color="#28180E" />
                                    </linearGradient>

                                    <linearGradient id="sq-light-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#F3DFC1" />
                                        <stop offset="100%" stop-color="#E8CFA8" />
                                    </linearGradient>

                                    <linearGradient id="sq-dark-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#BA8B64" />
                                        <stop offset="100%" stop-color="#A67651" />
                                    </linearGradient>

                                    <linearGradient id="board-sheen" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.14" />
                                        <stop offset="45%" stop-color="#FFFFFF" stop-opacity="0.02" />
                                        <stop offset="100%" stop-color="#0F172A" stop-opacity="0.12" />
                                    </linearGradient>

                                    {{-- Realistic Wood Grain Pattern Overlay --}}
                                    <pattern id="wood-grain" width="160" height="40" patternUnits="userSpaceOnUse">
                                        <path d="M0 7 Q40 4 80 7 T160 7" fill="none" stroke="#5A371E" stroke-width="0.6" stroke-opacity="0.07" />
                                        <path d="M0 16 Q45 19 90 15 T160 17" fill="none" stroke="#FFFFFF" stroke-width="0.5" stroke-opacity="0.06" />
                                        <path d="M0 26 Q35 23 75 27 T160 25" fill="none" stroke="#4A2B16" stroke-width="0.7" stroke-opacity="0.06" />
                                        <path d="M0 35 Q50 38 100 34 T160 36" fill="none" stroke="#5A371E" stroke-width="0.5" stroke-opacity="0.05" />
                                    </pattern>

                                    {{-- 3D Sculpted Piece Gradients --}}
                                    <linearGradient id="white-piece-grad" x1="15%" y1="5%" x2="88%" y2="95%">
                                        <stop offset="0%" stop-color="#FFFFFF" />
                                        <stop offset="55%" stop-color="#F6F1E7" />
                                        <stop offset="100%" stop-color="#D7CCBA" />
                                    </linearGradient>

                                    <linearGradient id="black-piece-grad" x1="18%" y1="5%" x2="88%" y2="95%">
                                        <stop offset="0%" stop-color="#4B5563" />
                                        <stop offset="42%" stop-color="#222938" />
                                        <stop offset="100%" stop-color="#0D131F" />
                                    </linearGradient>

                                    {{-- Soft Grounded Shadows --}}
                                    <filter id="piece-shadow" x="-20%" y="-15%" width="145%" height="145%">
                                        <feDropShadow dx="0.6" dy="1.8" stdDeviation="1.15" flood-color="#0B0F19" flood-opacity="0.42" />
                                    </filter>

                                    <filter id="arrow-shadow" x="-20%" y="-20%" width="140%" height="140%">
                                        <feDropShadow dx="0" dy="1.5" stdDeviation="1.4" flood-color="#0F172A" flood-opacity="0.45" />
                                    </filter>

                                    <clipPath id="arcmove-board-clip">
                                        <rect x="0" y="0" width="320" height="320" rx="4" ry="4" />
                                    </clipPath>

                                    {{-- Uniform Arrowhead Markers (Identical Size) --}}
                                    <marker id="arrow-best-blue" viewBox="0 0 10 10" refX="7.5" refY="5" markerWidth="4.2" markerHeight="4.2" orient="auto-start-reverse">
                                        <path d="M 0 1 L 10 5 L 0 9 z" fill="#2563EB" />
                                    </marker>
                                    <marker id="arrow-alt-yellow" viewBox="0 0 10 10" refX="7.5" refY="5" markerWidth="4.2" markerHeight="4.2" orient="auto-start-reverse">
                                        <path d="M 0 1 L 10 5 L 0 9 z" fill="#EAB308" />
                                    </marker>
                                    <marker id="arrow-alt-red" viewBox="0 0 10 10" refX="7.5" refY="5" markerWidth="4.2" markerHeight="4.2" orient="auto-start-reverse">
                                        <path d="M 0 1 L 10 5 L 0 9 z" fill="#EF4444" />
                                    </marker>

                                    {{-- Realistic Staunton Vector Chess Pieces (40x40 coordinate space) --}}
                                    {{-- KING --}}
                                    <g id="piece-white-king" filter="url(#piece-shadow)">
                                        <path d="M20 4.8v5.4M17.4 7.3h5.2" stroke="#1E293B" stroke-width="1.9" stroke-linecap="round" />
                                        <path d="M20 10.2c-1.8 0-3 1.4-2.4 3.2h4.8c.6-1.8-.6-3.2-2.4-3.2z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.25" stroke-linejoin="round" />
                                        <path d="M12.2 24.4c-2.6-2.4-3.4-6.4-1.5-8.9 1.6-2.1 5.1-2.2 7.5.2L20 17.5l1.8-1.8c2.4-2.4 5.9-2.3 7.5-.2 1.9 2.5 1.1 6.5-1.5 8.9z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M20 13.4v10.8" stroke="#1E293B" stroke-width="1.1" stroke-linecap="round" />
                                        <path d="M12.2 24.4c2.4-1.3 13.2-1.3 15.6 0l-.8 3.2c-2.2-1.1-11.8-1.1-14 0z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.3" stroke-linejoin="round" />
                                        <path d="M10.4 29.6c0-1.1 1.1-1.9 2.6-1.9h14c1.5 0 2.6.8 2.6 1.9v2.2c0 1-1 1.7-2.4 1.7H12.8c-1.4 0-2.4-.7-2.4-1.7z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" />
                                        <path d="M12.5 30.8h15" stroke="#94A3B8" stroke-width="0.9" stroke-linecap="round" />
                                    </g>
                                    <g id="piece-black-king" filter="url(#piece-shadow)">
                                        <path d="M20 4.8v5.4M17.4 7.3h5.2" stroke="#0F172A" stroke-width="2.6" stroke-linecap="round" />
                                        <path d="M20 4.8v5.4M17.4 7.3h5.2" stroke="#E2E8F0" stroke-width="1.3" stroke-linecap="round" />
                                        <path d="M20 10.2c-1.8 0-3 1.4-2.4 3.2h4.8c.6-1.8-.6-3.2-2.4-3.2z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.25" stroke-linejoin="round" />
                                        <path d="M12.2 24.4c-2.6-2.4-3.4-6.4-1.5-8.9 1.6-2.1 5.1-2.2 7.5.2L20 17.5l1.8-1.8c2.4-2.4 5.9-2.3 7.5-.2 1.9 2.5 1.1 6.5-1.5 8.9z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M20 13.4v10.4" stroke="#CBD5E1" stroke-width="1" stroke-linecap="round" stroke-opacity="0.8" />
                                        <path d="M12.2 24.4c2.4-1.3 13.2-1.3 15.6 0l-.8 3.2c-2.2-1.1-11.8-1.1-14 0z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.3" stroke-linejoin="round" />
                                        <path d="M13 24.8c2.3-.9 11.7-.9 14 0" fill="none" stroke="#CBD5E1" stroke-width="0.9" stroke-opacity="0.75" />
                                        <path d="M10.4 29.6c0-1.1 1.1-1.9 2.6-1.9h14c1.5 0 2.6.8 2.6 1.9v2.2c0 1-1 1.7-2.4 1.7H12.8c-1.4 0-2.4-.7-2.4-1.7z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" />
                                        <path d="M12.5 30.6h15" stroke="#94A3B8" stroke-width="0.9" stroke-linecap="round" stroke-opacity="0.75" />
                                    </g>

                                    {{-- QUEEN --}}
                                    <g id="piece-white-queen" filter="url(#piece-shadow)">
                                        <circle cx="8.2" cy="11.6" r="1.7" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.2" />
                                        <circle cx="13.8" cy="8.8" r="1.75" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.2" />
                                        <circle cx="20" cy="7.6" r="1.9" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.2" />
                                        <circle cx="26.2" cy="8.8" r="1.75" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.2" />
                                        <circle cx="31.8" cy="11.6" r="1.7" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.2" />
                                        <path d="M9 13.4l3.5 12.6h15L31 13.4l-5.3 6.8.5-9.5-4.4 7.7L20 9.6l-1.8 8.8-4.4-7.7.5 9.5z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M12.2 26c2.6-1 13-1 15.6 0l-.5 2.4H12.7z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.25" stroke-linejoin="round" />
                                        <path d="M10.2 29.8c0-1 1-1.7 2.4-1.7h14.8c1.4 0 2.4.7 2.4 1.7v2c0 1-1 1.7-2.4 1.7H12.6c-1.4 0-2.4-.7-2.4-1.7z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" />
                                        <path d="M12.5 31h15" stroke="#94A3B8" stroke-width="0.9" stroke-linecap="round" />
                                    </g>
                                    <g id="piece-black-queen" filter="url(#piece-shadow)">
                                        <circle cx="8.2" cy="11.6" r="1.7" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.2" />
                                        <circle cx="13.8" cy="8.8" r="1.75" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.2" />
                                        <circle cx="20" cy="7.6" r="1.9" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.2" />
                                        <circle cx="26.2" cy="8.8" r="1.75" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.2" />
                                        <circle cx="31.8" cy="11.6" r="1.7" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.2" />
                                        <path d="M9 13.4l3.5 12.6h15L31 13.4l-5.3 6.8.5-9.5-4.4 7.7L20 9.6l-1.8 8.8-4.4-7.7.5 9.5z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M12.8 25.4c2.4-.8 12-.8 14.4 0" fill="none" stroke="#CBD5E1" stroke-width="0.9" stroke-opacity="0.8" />
                                        <path d="M12.2 26c2.6-1 13-1 15.6 0l-.5 2.4H12.7z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.25" stroke-linejoin="round" />
                                        <path d="M10.2 29.8c0-1 1-1.7 2.4-1.7h14.8c1.4 0 2.4.7 2.4 1.7v2c0 1-1 1.7-2.4 1.7H12.6c-1.4 0-2.4-.7-2.4-1.7z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" />
                                        <path d="M12.5 30.8h15" stroke="#94A3B8" stroke-width="0.9" stroke-linecap="round" stroke-opacity="0.75" />
                                    </g>

                                    {{-- ROOK --}}
                                    <g id="piece-white-rook" filter="url(#piece-shadow)">
                                        <path d="M11 8.5h4.2v3.3h2.8V8.5h4v3.3h2.8V8.5H29v5.3l-2.3 2.1v10h-13.4v-10L11 13.8z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M11.6 13.9h16.8M13.5 16h13M13.5 25.8h13" stroke="#1E293B" stroke-width="1.05" stroke-linecap="round" />
                                        <path d="M11.5 26.2h17l1.3 2.6H10.2z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.3" stroke-linejoin="round" />
                                        <rect x="9.6" y="29" width="20.8" height="4.2" rx="1.6" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" />
                                        <path d="M12.2 31.1h15.6" stroke="#94A3B8" stroke-width="0.9" stroke-linecap="round" />
                                    </g>
                                    <g id="piece-black-rook" filter="url(#piece-shadow)">
                                        <path d="M11 8.5h4.2v3.3h2.8V8.5h4v3.3h2.8V8.5H29v5.3l-2.3 2.1v10h-13.4v-10L11 13.8z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M12.2 13.8h15.6M14.2 16h11.6M14.2 25.5h11.6" stroke="#CBD5E1" stroke-width="0.9" stroke-linecap="round" stroke-opacity="0.72" />
                                        <path d="M11.5 26.2h17l1.3 2.6H10.2z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.3" stroke-linejoin="round" />
                                        <rect x="9.6" y="29" width="20.8" height="4.2" rx="1.6" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" />
                                        <path d="M12.2 31h15.6" stroke="#94A3B8" stroke-width="0.9" stroke-linecap="round" stroke-opacity="0.75" />
                                    </g>

                                    {{-- BISHOP --}}
                                    <g id="piece-white-bishop" filter="url(#piece-shadow)">
                                        <circle cx="20" cy="7.2" r="2.1" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.3" />
                                        <path d="M20 9.6c-4.4 2.5-6.6 6.4-6.4 10.6.1 2.2 1.2 4 2.8 5.2h7.2c1.6-1.2 2.7-3 2.8-5.2.2-4.2-2-8.1-6.4-10.6z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M23.5 13.3l-4.2 4.3" stroke="#1E293B" stroke-width="1.5" stroke-linecap="round" />
                                        <path d="M15.4 23.2h9.2" stroke="#1E293B" stroke-width="1.1" stroke-linecap="round" />
                                        <rect x="13.2" y="25.2" width="13.6" height="2.8" rx="1.3" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.3" />
                                        <path d="M10.4 30.8c1.8-1.8 4.4-2.4 9.6-1.4 5.2-1 7.8-.4 9.6 1.4l-.8 2.4c-2.4-1.3-5.8-1.4-8.8-.3-3-1.1-6.4-1-8.8.3z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" stroke-linejoin="round" />
                                    </g>
                                    <g id="piece-black-bishop" filter="url(#piece-shadow)">
                                        <circle cx="20" cy="7.2" r="2.1" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.3" />
                                        <path d="M20 9.6c-4.4 2.5-6.6 6.4-6.4 10.6.1 2.2 1.2 4 2.8 5.2h7.2c1.6-1.2 2.7-3 2.8-5.2.2-4.2-2-8.1-6.4-10.6z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M23.4 13.4l-4.1 4.2" stroke="#E2E8F0" stroke-width="1.35" stroke-linecap="round" stroke-opacity="0.9" />
                                        <path d="M15.4 23.2h9.2" stroke="#CBD5E1" stroke-width="0.95" stroke-linecap="round" stroke-opacity="0.75" />
                                        <rect x="13.2" y="25.2" width="13.6" height="2.8" rx="1.3" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.3" />
                                        <path d="M10.4 30.8c1.8-1.8 4.4-2.4 9.6-1.4 5.2-1 7.8-.4 9.6 1.4l-.8 2.4c-2.4-1.3-5.8-1.4-8.8-.3-3-1.1-6.4-1-8.8.3z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" stroke-linejoin="round" />
                                    </g>

                                    {{-- KNIGHT (Sculpted Staunton Horse) --}}
                                    <g id="piece-white-knight" filter="url(#piece-shadow)">
                                        <path d="M13 27.6c.2-4.2 2.2-6.6 5.2-8.5l.6-1.5c-1.8 1.2-3.5 1.8-5.3 1.9-1.1.1-2-.6-2.3-1.5-.3-.9.1-1.9.9-2.7l3.9-3.9c.7-1.6 1.8-3 3.7-3.6l1.3-2 2.1 2.2c4.4 1.5 6.8 5.6 6.8 11.7 0 2.6-.5 4.9-1.2 6.8H13z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M22.2 10.6c2.6 1.7 4.4 5.2 4.3 10.2-.1 2.2-.5 4-1 5.4" fill="none" stroke="#64748B" stroke-width="1" stroke-linecap="round" />
                                        <circle cx="17.2" cy="13.2" r="1.05" fill="#1E293B" />
                                        <circle cx="13.1" cy="16.9" r="0.65" fill="#1E293B" />
                                        <path d="M10.8 27.6h18.4l.8 2.1H10z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.3" stroke-linejoin="round" />
                                        <rect x="9.6" y="29.7" width="20.8" height="3.6" rx="1.5" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" />
                                        <path d="M12.2 31.5h15.6" stroke="#94A3B8" stroke-width="0.9" stroke-linecap="round" />
                                    </g>
                                    <g id="piece-black-knight" filter="url(#piece-shadow)">
                                        <path d="M13 27.6c.2-4.2 2.2-6.6 5.2-8.5l.6-1.5c-1.8 1.2-3.5 1.8-5.3 1.9-1.1.1-2-.6-2.3-1.5-.3-.9.1-1.9.9-2.7l3.9-3.9c.7-1.6 1.8-3 3.7-3.6l1.3-2 2.1 2.2c4.4 1.5 6.8 5.6 6.8 11.7 0 2.6-.5 4.9-1.2 6.8H13z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M22.2 10.6c2.6 1.7 4.4 5.2 4.3 10.2-.1 2.2-.5 4-1 5.4" fill="none" stroke="#CBD5E1" stroke-width="0.95" stroke-linecap="round" stroke-opacity="0.72" />
                                        <circle cx="17.2" cy="13.2" r="1.05" fill="#E2E8F0" />
                                        <circle cx="13.1" cy="16.9" r="0.65" fill="#CBD5E1" />
                                        <path d="M10.8 27.6h18.4l.8 2.1H10z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.3" stroke-linejoin="round" />
                                        <rect x="9.6" y="29.7" width="20.8" height="3.6" rx="1.5" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" />
                                        <path d="M12.2 31.4h15.6" stroke="#94A3B8" stroke-width="0.9" stroke-linecap="round" stroke-opacity="0.75" />
                                    </g>

                                    {{-- PAWN --}}
                                    <g id="piece-white-pawn" filter="url(#piece-shadow)">
                                        <circle cx="20" cy="12.6" r="4.1" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" />
                                        <path d="M15.6 17.4c1.3-.9 7.5-.9 8.8 0-.4 1-.9 1.6-1.6 1.9 1.2 2.4 2.1 4.9 2.6 7.5H14.6c.5-2.6 1.4-5.1 2.6-7.5-.7-.3-1.2-.9-1.6-1.9z" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" stroke-linejoin="round" />
                                        <rect x="11.4" y="26.8" width="17.2" height="2.6" rx="1.2" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.3" />
                                        <rect x="10.2" y="29.4" width="19.6" height="3.8" rx="1.6" fill="url(#white-piece-grad)" stroke="#1E293B" stroke-width="1.35" />
                                        <path d="M12.5 31.2h15" stroke="#94A3B8" stroke-width="0.9" stroke-linecap="round" />
                                    </g>
                                    <g id="piece-black-pawn" filter="url(#piece-shadow)">
                                        <circle cx="20" cy="12.6" r="4.1" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" />
                                        <path d="M15.6 17.4c1.3-.9 7.5-.9 8.8 0-.4 1-.9 1.6-1.6 1.9 1.2 2.4 2.1 4.9 2.6 7.5H14.6c.5-2.6 1.4-5.1 2.6-7.5-.7-.3-1.2-.9-1.6-1.9z" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" stroke-linejoin="round" />
                                        <path d="M17.2 18.8h5.6" stroke="#CBD5E1" stroke-width="0.85" stroke-linecap="round" stroke-opacity="0.7" />
                                        <rect x="11.4" y="26.8" width="17.2" height="2.6" rx="1.2" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.3" />
                                        <rect x="10.2" y="29.4" width="19.6" height="3.8" rx="1.6" fill="url(#black-piece-grad)" stroke="#090D16" stroke-width="1.35" />
                                        <path d="M12.5 31.1h15" stroke="#94A3B8" stroke-width="0.9" stroke-linecap="round" stroke-opacity="0.75" />
                                    </g>
                                </defs>

                                {{-- Wooden Outer Frame --}}
                                <rect x="0" y="0" width="336" height="336" rx="10" ry="10" fill="url(#board-frame-grad)" />
                                <rect x="1" y="1" width="334" height="334" rx="9" ry="9" fill="none" stroke="#8C6244" stroke-opacity="0.45" stroke-width="1" />
                                <rect x="7" y="7" width="322" height="322" rx="5" ry="5" fill="#1C110A" />

                                <g transform="translate(8, 8)" clip-path="url(#arcmove-board-clip)">
                                    {{-- 8x8 Realistic Maple & Walnut Squares --}}
                                    @php
                                        $files = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];
                                    @endphp
                                    @for ($row = 0; $row < 8; $row++)
                                        @for ($col = 0; $col < 8; $col++)
                                            @php
                                                $isLight = ($row + $col) % 2 === 0;
                                            @endphp
                                            <rect
                                                x="{{ $col * 40 }}"
                                                y="{{ $row * 40 }}"
                                                width="40"
                                                height="40"
                                                fill="{{ $isLight ? 'url(#sq-light-grad)' : 'url(#sq-dark-grad)' }}"
                                            />
                                        @endfor
                                    @endfor

                                    {{-- Subtle Wood Grain & Ambient Sheen --}}
                                    <rect x="0" y="0" width="320" height="320" fill="url(#wood-grain)" />
                                    <rect x="0" y="0" width="320" height="320" fill="url(#board-sheen)" />

                                    {{-- Subtle Tournament Last Move Highlight (c7 -> c5) --}}
                                    <rect x="80" y="40" width="40" height="40" fill="#F6F669" fill-opacity="0.42" />
                                    <rect x="80" y="120" width="40" height="40" fill="#F6F669" fill-opacity="0.42" />

                                    {{-- Rank Coordinates (8-1) on File a --}}
                                    @for ($row = 0; $row < 8; $row++)
                                        <text
                                            x="3"
                                            y="{{ $row * 40 + 11 }}"
                                            font-size="8.5"
                                            font-weight="700"
                                            font-family="Inter, sans-serif"
                                            fill="{{ $row % 2 === 0 ? '#8C5E3C' : '#F3DFC1' }}"
                                            opacity="0.9"
                                        >{{ 8 - $row }}</text>
                                    @endfor

                                    {{-- File Coordinates (a-h) on Rank 1 --}}
                                    @for ($col = 0; $col < 8; $col++)
                                        <text
                                            x="{{ $col * 40 + 33 }}"
                                            y="316"
                                            font-size="8.5"
                                            font-weight="700"
                                            font-family="Inter, sans-serif"
                                            fill="{{ $col % 2 === 0 ? '#F3DFC1' : '#8C5E3C' }}"
                                            opacity="0.9"
                                        >{{ $files[$col] }}</text>
                                    @endfor

                                    {{-- Middlegame Pieces --}}
                                    {{-- Black Pieces --}}
                                    <use href="#piece-black-rook" x="0" y="0" />      {{-- a8 --}}
                                    <use href="#piece-black-rook" x="200" y="0" />    {{-- f8 --}}
                                    <use href="#piece-black-king" x="240" y="0" />    {{-- g8 --}}
                                    <use href="#piece-black-pawn" x="0" y="40" />     {{-- a7 --}}
                                    <use href="#piece-black-pawn" x="40" y="40" />    {{-- b7 --}}
                                    <use href="#piece-black-queen" x="120" y="40" />  {{-- d7 --}}
                                    <use href="#piece-black-bishop" x="160" y="40" /> {{-- e7 --}}
                                    <use href="#piece-black-pawn" x="200" y="40" />   {{-- f7 --}}
                                    <use href="#piece-black-pawn" x="240" y="40" />   {{-- g7 --}}
                                    <use href="#piece-black-pawn" x="280" y="40" />   {{-- h7 --}}
                                    <use href="#piece-black-knight" x="80" y="80" />  {{-- c6 --}}
                                    <use href="#piece-black-pawn" x="120" y="80" />   {{-- d6 --}}
                                    <use href="#piece-black-pawn" x="80" y="120" />   {{-- c5 --}}

                                    {{-- White Pieces --}}
                                    <use href="#piece-white-bishop" x="80" y="160" /> {{-- c4 --}}
                                    <use href="#piece-white-pawn" x="160" y="160" />  {{-- e4 --}}
                                    <use href="#piece-white-knight" x="200" y="200" /> {{-- f3 --}}
                                    <use href="#piece-white-pawn" x="0" y="240" />    {{-- a2 --}}
                                    <use href="#piece-white-pawn" x="40" y="240" />   {{-- b2 --}}
                                    <use href="#piece-white-pawn" x="80" y="240" />   {{-- c2 --}}
                                    <use href="#piece-white-queen" x="120" y="240" /> {{-- d2 --}}
                                    <use href="#piece-white-pawn" x="200" y="240" />  {{-- f2 --}}
                                    <use href="#piece-white-pawn" x="240" y="240" />  {{-- g2 --}}
                                    <use href="#piece-white-pawn" x="280" y="240" />  {{-- h2 --}}
                                    <use href="#piece-white-rook" x="120" y="280" />  {{-- d1 --}}
                                    <use href="#piece-white-rook" x="160" y="280" />  {{-- e1 --}}
                                    <use href="#piece-white-king" x="240" y="280" />  {{-- g1 --}}

                                    {{-- Engine Recommendation Arrows Overlay --}}
                                    <g filter="url(#arrow-shadow)">
                                        {{-- Arrow #3 (Alternatif #3 64% - Red, Uniform Width): Qd2 -> a5 --}}
                                        <path
                                            d="M 134 254 L 30 150"
                                            fill="none"
                                            stroke="#EF4444"
                                            stroke-width="5.5"
                                            stroke-linecap="round"
                                            opacity="0.94"
                                            marker-end="url(#arrow-alt-red)"
                                        />
                                        <rect x="43" y="172" width="34" height="17" rx="8" fill="#0F172A" fill-opacity="0.9" stroke="#EF4444" stroke-width="1.6" />
                                        <text x="60" y="180.5" text-anchor="middle" dominant-baseline="central" font-size="9.5" font-weight="700" font-family="Inter, sans-serif" fill="#FFFFFF">64%</text>

                                        {{-- Arrow #2 (Alternatif #2 71% - Yellow, Uniform Width): Bc4 -> f7 --}}
                                        <path
                                            d="M 106 174 L 210 70"
                                            fill="none"
                                            stroke="#EAB308"
                                            stroke-width="5.5"
                                            stroke-linecap="round"
                                            opacity="0.95"
                                            marker-end="url(#arrow-alt-yellow)"
                                        />
                                        <rect x="163" y="95" width="34" height="17" rx="8" fill="#0F172A" fill-opacity="0.9" stroke="#EAB308" stroke-width="1.6" />
                                        <text x="180" y="103.5" text-anchor="middle" dominant-baseline="central" font-size="9.5" font-weight="700" font-family="Inter, sans-serif" fill="#FFFFFF">71%</text>

                                        {{-- Arrow #1 (Terbaik #1 78% - Blue, Uniform Width, L-shaped Knight jump): Nf3 -> g5 --}}
                                        <path
                                            d="M 220 220 L 260 220 L 260 152"
                                            fill="none"
                                            stroke="#2563EB"
                                            stroke-width="5.5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            opacity="0.96"
                                            marker-end="url(#arrow-best-blue)"
                                        />
                                        <rect x="243" y="176" width="34" height="17" rx="8" fill="#0F172A" fill-opacity="0.9" stroke="#2563EB" stroke-width="1.6" />
                                        <text x="260" y="184.5" text-anchor="middle" dominant-baseline="central" font-size="9.5" font-weight="700" font-family="Inter, sans-serif" fill="#FFFFFF">78%</text>
                                    </g>
                                </g>
                            </svg>
                        </div>

                        {{-- Card Footer: Mini Legend --}}
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-800 pt-3 text-[11px] font-medium text-slate-300 sm:mt-3.5 sm:text-xs">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-[#2563EB]"></span>
                                78% Terbaik #1
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-[#EAB308]"></span>
                                71% Alternatif #2
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-[#EF4444]"></span>
                                64% Alternatif #3
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features & Mode 1 / Mode 2 Section --}}
    <section id="fitur" class="py-12 sm:py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Dua Mode Analisis yang Praktis &amp; Stabil
                </h2>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600 sm:mt-3 sm:text-base">
                    Pilih cara kerja yang paling nyaman, otomatis mengikuti papan atau pindai cepat saat dibutuhkan.
                </p>
            </div>

            <div class="mt-8 grid gap-5 sm:mt-12 sm:gap-6 md:grid-cols-2">
                <div class="card transition-shadow duration-300 hover:shadow-md" data-reveal data-reveal-delay="50">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-600/20">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5 14.25 2.25 12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" />
                        </svg>
                    </div>
                    <span class="mt-4 inline-flex text-xs font-semibold uppercase tracking-wider text-blue-700 sm:mt-5">MODE 1 &bull; OTOMATIS</span>
                    <h3 class="mt-1 text-lg font-semibold text-slate-900 sm:text-xl">
                        Ikuti Papan Secara Otomatis
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:mt-2.5">
                        Setiap kali bidak berpindah, ArcMove langsung membaca posisi terbaru dan memperbarui 3 panah rekomendasi beserta akurasinya di layar.
                    </p>
                    <ul class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm text-slate-700">
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Cocok untuk permainan tempo cepat</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Praktis tanpa perlu menekan tombol di setiap giliran</span>
                        </li>
                    </ul>
                </div>

                <div class="card transition-shadow duration-300 hover:shadow-md" data-reveal data-reveal-delay="140">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-blue-600 ring-1 ring-blue-600/20">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 3.75H6A2.25 2.25 0 0 0 3.75 6v1.5M16.5 3.75H18A2.25 2.25 0 0 1 20.25 6v1.5m0 9V18A2.25 2.25 0 0 1 18 20.25h-1.5m-9 0H6A2.25 2.25 0 0 1 3.75 18v-1.5M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </div>
                    <span class="mt-4 inline-flex text-xs font-semibold uppercase tracking-wider text-sky-700 sm:mt-5">MODE 2 &bull; MANUAL 1-KETUK</span>
                    <h3 class="mt-1 text-lg font-semibold text-slate-900 sm:text-xl">
                        Pindai Cepat Saat Dibutuhkan
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:mt-2.5">
                        Cukup ketuk tombol mengambang satu kali untuk melihat 3 panah rekomendasi beserta akurasinya di layar.
                    </p>
                    <ul class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm text-slate-700">
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-sky-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Alur permainan tetap natural</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-sky-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Kendali penuh di setiap giliran anda</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- Dynamic Pricing Section --}}
    <section id="harga" class="border-y border-slate-200 bg-white py-12 sm:py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Pilih Paket Lisensi ArcMove
                </h2>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600 sm:mt-3 sm:text-base">
                    Pembayaran otomatis via QRIS, e-Wallet, dan Virtual Account. License Key &amp; tautan unduh aplikasi langsung muncul begitu pembayaran lunas.
                </p>
            </div>

            <div class="mx-auto mt-6 grid max-w-md gap-3.5 sm:mt-10 sm:gap-5 lg:max-w-none lg:grid-cols-3 lg:gap-6">
                @forelse ($packages as $package)
                    @php
                        $isPopular = $package->badge_text && str_contains(strtolower($package->badge_text), 'populer');
                    @endphp
                    <div
                        class="{{ $isPopular ? 'card-highlighted' : 'card' }} flex flex-col justify-between !p-4 transition-shadow duration-300 hover:shadow-md sm:!p-6"
                        data-reveal
                        data-reveal-delay="{{ $loop->index * 90 }}"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-base font-semibold text-slate-900 sm:text-lg">{{ $package->name }}</h3>
                                @if ($package->badge_text)
                                    <span class="{{ $package->is_lifetime ? 'badge-info' : 'badge-brand' }} shrink-0">
                                        {{ $package->badge_text }}
                                    </span>
                                @endif
                            </div>

                            <div class="mt-2.5 flex items-baseline gap-1.5 sm:mt-4">
                                <span class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                                    {{ $package->formattedPrice() }}
                                </span>
                                <span class="text-xs text-slate-500 sm:text-sm">
                                    {{ $package->is_lifetime ? '/ sekali bayar' : "/ {$package->duration_days} hari" }}
                                </span>
                            </div>

                            <ul class="mt-3.5 space-y-2 border-t border-slate-100 pt-3.5 text-xs leading-snug text-slate-600 sm:mt-5 sm:space-y-2.5 sm:pt-5 sm:text-sm sm:leading-relaxed">
                                @foreach (($package->features_json ?? []) as $feature)
                                    <li class="flex items-start gap-2">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-blue-600 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="mt-5 sm:mt-7">
                            <a href="{{ route('checkout.show', $package) }}" class="{{ $isPopular ? 'btn-primary' : 'btn-secondary' }} w-full py-2.5 text-center text-sm sm:py-3">
                                Beli {{ $package->name }}
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500 sm:p-10">
                        Belum ada paket lisensi aktif saat ini.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 3-Step Activation Guide --}}
    <section id="cara-aktivasi" class="py-12 sm:py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Cara Pembelian &amp; Aktivasi dalam 3 Langkah
                </h2>
                <p class="mt-2.5 text-sm text-slate-600 sm:mt-3 sm:text-base">
                    Tidak perlu membuat akun. Cukup masukkan Email &amp; WhatsApp aktif saat checkout.
                </p>
            </div>

            <div class="mt-8 grid gap-5 sm:mt-12 sm:gap-6 md:grid-cols-3">
                <div class="card transition-shadow duration-300 hover:shadow-md" data-reveal data-reveal-delay="0">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 font-mono text-sm font-bold text-sky-400">01</span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">Checkout &amp; Selesaikan Pembayaran</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Pilih durasi paket, isi Email dan WhatsApp aktif, lalu selesaikan pembayaran melalui QRIS, GoPay, Dana, ShopeePay, atau Virtual Account.
                    </p>
                </div>

                <div class="card transition-shadow duration-300 hover:shadow-md" data-reveal data-reveal-delay="90">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 font-mono text-sm font-bold text-sky-400">02</span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">Terima License Key &amp; Aplikasi</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Begitu pembayaran lunas, License Key, tombol unduh aplikasi, dan panduan lengkap penggunaan langsung tampil di halaman pesanan serta dikirim ke email Anda.
                    </p>
                </div>

                <div class="card transition-shadow duration-300 hover:shadow-md" data-reveal data-reveal-delay="180">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 font-mono text-sm font-bold text-sky-400">03</span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">Pasang &amp; Aktivasi</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Pasang aplikasi ArcMove di HP Android (.apk) atau PC Windows (.exe), lalu tempel License Key yang sama untuk langsung mulai menganalisis.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Interactive FAQ Accordion (Alpine.js) --}}
    <section id="faq" class="border-t border-slate-200 bg-white py-12 sm:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8" x-data="{ openItem: 0 }">
            <div class="text-center" data-reveal>
                <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Pertanyaan yang Sering Diajukan (FAQ)
                </h2>
                <p class="mt-2.5 text-sm text-slate-600 sm:mt-3 sm:text-base">
                    Informasi perangkat Android &amp; Windows yang didukung, kebijakan 1 License Key (1 Android + 1 Windows), dan prosedur Reset Device.
                </p>
            </div>

            @php
               $faqs = [
    [
        'q' => 'Apa spesifikasi minimum perangkat untuk menjalankan ArcMove?',
        'a' => 'ArcMove mendukung HP Android modern (Android 8.0 ke atas, 64-bit, tanpa root) serta PC/laptop Windows 10/11 (64-bit). Aplikasi dirancang ringan sehingga proses analisis berjalan cepat langsung di perangkat Anda.',
    ],
    [
        'q' => 'Kapan License Key saya terima dan kapan masa aktifnya mulai dihitung?',
        'a' => 'Begitu pembayaran lunas terverifikasi otomatis, License Key dan tautan unduh aplikasi Android (.apk) maupun Windows (.exe) langsung muncul di halaman pesanan sekaligus dikirim ke email Anda dalam hitungan detik. Masa aktif lisensi baru mulai dihitung saat aktivasi pertama di perangkat Anda.',
    ],
    [
        'q' => 'Apa perbedaan Mode 1 (Otomatis) dan Mode 2 (Manual 1-Ketuk)?',
        'a' => 'Mode 1 memantau perubahan posisi bidak di layar secara otomatis dan menampilkan hingga 3 panah rekomendasi langkah terbaik beserta persentase akurasinya. Mode 2 bekerja dengan satu ketukan pada tombol mengambang kapan pun Anda ingin memindai posisi papan lebih ringan dan responsif. Kedua mode terbuka penuh di semua paket.',
    ],
    [
        'q' => 'Apakah 1 License Key bisa digunakan di Android dan Windows sekaligus?',
        'a' => 'Ya! Setiap 1 License Key berlaku untuk 1 perangkat Android + 1 PC Windows secara bersamaan. Jika Anda memasang ulang aplikasi di perangkat yang sama, Anda tetap dapat melakukan aktivasi ulang menggunakan License Key yang sama secara otomatis.',
    ],
    [
        'q' => 'Bagaimana jika saya berganti HP atau PC (Reset Device)?',
        'a' => 'Jika Anda berganti HP Android atau PC Windows, cukup hubungi tim dukungan resmi kami melalui WhatsApp atau Email dengan menyertakan Nomor Pesanan dan License Key Anda. Admin dapat melakukan Reset Device secara terpisah untuk slot Android atau slot Windows dengan sisa masa aktif tetap utuh.',
    ],
    [
        'q' => 'Apakah aplikasi tetap bisa digunakan tanpa koneksi internet?',
        'a' => 'Ya. Setelah aktivasi berhasil, status lisensi tersimpan aman di perangkat sehingga seluruh fitur analisis tetap berjalan penuh secara offline hingga 48 jam sebelum memerlukan verifikasi ulang singkat melalui internet.',
    ],
    [
        'q' => 'Bagaimana cara memasang aplikasi dan mengunduh pembaruan versi terbaru?',
        'a' => 'Untuk Android, buka file .apk dan izinkan "Install Unknown Apps" bila diminta. Untuk Windows, jalankan file .exe (jika muncul pop-up Windows protected your PC / SmartScreen, klik More info lalu Run anyway). Anda dapat membuka halaman Cek Pesanan kapan saja untuk mengunduh versi terbaru.',
    ],
    [
        'q' => 'Bagaimana agar akun saya tetap aman / tidak mudah terkena banned?',
        'a' => 'Kunci utamanya adalah membaca dan mematuhi Panduan & Aturan Penggunaan (PDF) yang Anda terima di halaman pesanan setelah pembelian selesai. Panduan tersebut berisi aturan penggunaan agar akun bisa tetap aman.',
    ],
];
            @endphp

            <div class="mt-8 divide-y divide-slate-200 rounded-2xl bg-white ring-1 ring-slate-200 sm:mt-10" data-reveal>
                @foreach ($faqs as $index => $faq)
                    <div class="p-4 sm:p-6">
                        <button
                            type="button"
                            @click="openItem = openItem === {{ $index }} ? null : {{ $index }}"
                            class="flex w-full items-center justify-between gap-4 py-0.5 text-left"
                        >
                            <span class="text-sm font-semibold text-slate-900 sm:text-base">{{ $faq['q'] }}</span>
                            <svg
                                :class="openItem === {{ $index }} ? 'rotate-180 text-blue-600' : 'text-slate-400'"
                                class="h-5 w-5 shrink-0 transition-transform duration-200"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                                stroke="currentColor"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                        <div
                            x-show="openItem === {{ $index }}"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="mt-2.5 text-sm leading-relaxed text-slate-600 sm:mt-3"
                        >
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
