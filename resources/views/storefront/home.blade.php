@extends('layouts.public')

@section('title', 'ArcMove — Aplikasi Analisis Papan Catur & Pelatih Evaluasi Langkah Android')

@section('content')
    {{-- Hero Section --}}
    <section class="relative overflow-hidden bg-slate-900 font-sans text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
            <div class="grid items-center gap-8 sm:gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-7">
                    <span class="hero-enter inline-flex items-center gap-2 rounded-full bg-sky-400/10 px-3 py-1 text-[11px] font-semibold text-sky-400 ring-1 ring-inset ring-sky-400/30 sm:px-3.5 sm:text-xs">
                        <span class="h-1.5 w-1.5 rounded-full bg-sky-400"></span>
                        ArcMove v2.0 &bull; Analisis Catur Android
                    </span>

                    <h1 class="hero-enter hero-delay-1 mt-3.5 font-sans text-[1.65rem] font-bold leading-[1.2] tracking-tight text-white sm:mt-5 sm:text-4xl lg:text-5xl">
                        Analisis Catur Instan dengan 3 Panah Langkah Terbaik
                    </h1>

                    <p class="hero-enter hero-delay-2 mt-3.5 font-sans text-sm leading-relaxed text-slate-300 sm:mt-5 sm:text-lg">
                        Lihat <strong class="text-white">3 rekomendasi langkah beserta persentase akurasinya</strong> langsung di layar Android. Tanpa root, ringan, dan aktivasi instan.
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
                        <div class="mb-3.5 flex items-center justify-between">
                            <div class="inline-flex items-center gap-2 text-xs font-semibold text-slate-200">
                                <span class="relative flex h-2.5 w-2.5">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                </span>
                                <span>Analisis Real-Time</span>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2.5 py-0.5 font-mono text-xs font-bold text-emerald-400 ring-1 ring-inset ring-emerald-500/30">
                                +1.8
                            </span>
                        </div>

                        {{-- Inline 8x8 Vector Chessboard SVG --}}
                        <div class="overflow-hidden rounded-xl ring-1 ring-white/10">
                            <svg
                                viewBox="0 0 320 320"
                                class="block h-auto w-full select-none"
                                role="img"
                                aria-label="Ilustrasi papan catur ArcMove dengan 3 panah rekomendasi langkah terbaik"
                            >
                                <defs>
                                    <clipPath id="arcmove-board-clip">
                                        <rect x="0" y="0" width="320" height="320" rx="8" ry="8" />
                                    </clipPath>

                                    {{-- Uniform Arrowhead Markers (Identical Size) --}}
                                    <marker id="arrow-best-blue" viewBox="0 0 10 10" refX="7.5" refY="5" markerWidth="4.2" markerHeight="4.2" orient="auto-start-reverse">
                                        <path d="M 0 1 L 10 5 L 0 9 z" fill="#38BDF8" />
                                    </marker>
                                    <marker id="arrow-alt-green" viewBox="0 0 10 10" refX="7.5" refY="5" markerWidth="4.2" markerHeight="4.2" orient="auto-start-reverse">
                                        <path d="M 0 1 L 10 5 L 0 9 z" fill="#10B981" />
                                    </marker>
                                    <marker id="arrow-tactic-amber" viewBox="0 0 10 10" refX="7.5" refY="5" markerWidth="4.2" markerHeight="4.2" orient="auto-start-reverse">
                                        <path d="M 0 1 L 10 5 L 0 9 z" fill="#F59E0B" />
                                    </marker>

                                    {{-- Clean Vector Chess Piece Silhouettes (40x40 square coordinate space) --}}
                                    <g id="piece-white-king">
                                        <path d="M20 6v5M17.5 8.5h5" stroke="#0F172A" stroke-width="2" stroke-linecap="round"/>
                                        <path d="M20 12c-4.5 0-8 2.8-8 6.5 0 2.5 1.8 4.8 3.2 6.5h9.6c1.4-1.7 3.2-4 3.2-6.5 0-3.7-3.5-6.5-8-6.5z" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.6" stroke-linejoin="round"/>
                                        <rect x="12.5" y="25.5" width="15" height="3.2" rx="1.4" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                        <rect x="10.5" y="29.5" width="19" height="3.5" rx="1.5" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                    </g>
                                    <g id="piece-black-king">
                                        <path d="M20 6v5M17.5 8.5h5" stroke="#E2E8F0" stroke-width="2" stroke-linecap="round"/>
                                        <path d="M20 12c-4.5 0-8 2.8-8 6.5 0 2.5 1.8 4.8 3.2 6.5h9.6c1.4-1.7 3.2-4 3.2-6.5 0-3.7-3.5-6.5-8-6.5z" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.5" stroke-linejoin="round"/>
                                        <rect x="12.5" y="25.5" width="15" height="3.2" rx="1.4" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.4"/>
                                        <rect x="10.5" y="29.5" width="19" height="3.5" rx="1.5" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.4"/>
                                    </g>

                                    <g id="piece-white-queen">
                                        <circle cx="10.5" cy="12" r="1.8" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.3"/>
                                        <circle cx="15.2" cy="9.5" r="1.8" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.3"/>
                                        <circle cx="20" cy="8.5" r="2" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.3"/>
                                        <circle cx="24.8" cy="9.5" r="1.8" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.3"/>
                                        <circle cx="29.5" cy="12" r="1.8" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.3"/>
                                        <path d="M11 14l2.8 11.5h12.4L29 14l-4.5 6-4.5-8-4.5 8L11 14z" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.6" stroke-linejoin="round"/>
                                        <rect x="11" y="26.5" width="18" height="3" rx="1.3" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                        <rect x="10" y="30" width="20" height="3" rx="1.4" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                    </g>
                                    <g id="piece-black-queen">
                                        <circle cx="10.5" cy="12" r="1.8" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.2"/>
                                        <circle cx="15.2" cy="9.5" r="1.8" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.2"/>
                                        <circle cx="20" cy="8.5" r="2" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.2"/>
                                        <circle cx="24.8" cy="9.5" r="1.8" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.2"/>
                                        <circle cx="29.5" cy="12" r="1.8" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.2"/>
                                        <path d="M11 14l2.8 11.5h12.4L29 14l-4.5 6-4.5-8-4.5 8L11 14z" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.4" stroke-linejoin="round"/>
                                        <rect x="11" y="26.5" width="18" height="3" rx="1.3" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.3"/>
                                        <rect x="10" y="30" width="20" height="3" rx="1.4" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.3"/>
                                    </g>

                                    <g id="piece-white-rook">
                                        <path d="M12 10h3.5v3h3v-3h3v3h3v-3H28v5l-2 2v8.5h-12V17l-2-2v-5z" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.6" stroke-linejoin="round"/>
                                        <rect x="12" y="26" width="16" height="3" rx="1.2" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                        <rect x="10.5" y="29.5" width="19" height="3.5" rx="1.4" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                    </g>
                                    <g id="piece-black-rook">
                                        <path d="M12 10h3.5v3h3v-3h3v3h3v-3H28v5l-2 2v8.5h-12V17l-2-2v-5z" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.4" stroke-linejoin="round"/>
                                        <rect x="12" y="26" width="16" height="3" rx="1.2" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.3"/>
                                        <rect x="10.5" y="29.5" width="19" height="3.5" rx="1.4" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.3"/>
                                    </g>

                                    <g id="piece-white-bishop">
                                        <circle cx="20" cy="8.5" r="2.2" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                        <path d="M20 11c-4.2 2.4-6 6-6 9.5 0 2.3 1.4 4.2 3 5.5h6c1.6-1.3 3-3.2 3-5.5 0-3.5-1.8-7.1-6-9.5z" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.6" stroke-linejoin="round"/>
                                        <path d="M17.5 18.5h5M20 16v5" stroke="#0F172A" stroke-width="1.4" stroke-linecap="round"/>
                                        <rect x="11.5" y="26.5" width="17" height="3" rx="1.3" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                        <rect x="10.5" y="30" width="19" height="3" rx="1.4" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                    </g>
                                    <g id="piece-black-bishop">
                                        <circle cx="20" cy="8.5" r="2.2" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.3"/>
                                        <path d="M20 11c-4.2 2.4-6 6-6 9.5 0 2.3 1.4 4.2 3 5.5h6c1.6-1.3 3-3.2 3-5.5 0-3.5-1.8-7.1-6-9.5z" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.4" stroke-linejoin="round"/>
                                        <path d="M17.5 18.5h5M20 16v5" stroke="#CBD5E1" stroke-width="1.3" stroke-linecap="round"/>
                                        <rect x="11.5" y="26.5" width="17" height="3" rx="1.3" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.3"/>
                                        <rect x="10.5" y="30" width="19" height="3" rx="1.4" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.3"/>
                                    </g>

                                    <g id="piece-white-knight">
                                        <path d="M14.5 26.5c0-4.5 2-6.5 4.2-8.2l-2.7 1.2c-1.5.6-3-.2-3.4-1.5l-.6-2 4.5-4.5c.8-1.8 2.2-3 4.5-3h1.5l1.5 2.5c3 1.8 4.5 5.2 4.5 10.5v5h-14z" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.6" stroke-linejoin="round"/>
                                        <circle cx="17.8" cy="14" r="1.1" fill="#0F172A"/>
                                        <rect x="11" y="27" width="18" height="2.8" rx="1.2" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                        <rect x="10" y="30.2" width="20" height="3" rx="1.4" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                    </g>
                                    <g id="piece-black-knight">
                                        <path d="M14.5 26.5c0-4.5 2-6.5 4.2-8.2l-2.7 1.2c-1.5.6-3-.2-3.4-1.5l-.6-2 4.5-4.5c.8-1.8 2.2-3 4.5-3h1.5l1.5 2.5c3 1.8 4.5 5.2 4.5 10.5v5h-14z" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.4" stroke-linejoin="round"/>
                                        <circle cx="17.8" cy="14" r="1.1" fill="#CBD5E1"/>
                                        <rect x="11" y="27" width="18" height="2.8" rx="1.2" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.3"/>
                                        <rect x="10" y="30.2" width="20" height="3" rx="1.4" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.3"/>
                                    </g>

                                    <g id="piece-white-pawn">
                                        <circle cx="20" cy="14" r="4.2" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.6"/>
                                        <path d="M16 19.2c1.2-.8 6.8-.8 8 0l1.5 7.3h-11l1.5-7.3z" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.6" stroke-linejoin="round"/>
                                        <rect x="11.5" y="27" width="17" height="3.8" rx="1.6" fill="#FFFFFF" stroke="#0F172A" stroke-width="1.5"/>
                                    </g>
                                    <g id="piece-black-pawn">
                                        <circle cx="20" cy="14" r="4.2" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.4"/>
                                        <path d="M16 19.2c1.2-.8 6.8-.8 8 0l1.5 7.3h-11l1.5-7.3z" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.4" stroke-linejoin="round"/>
                                        <rect x="11.5" y="27" width="17" height="3.8" rx="1.6" fill="#0F172A" stroke="#CBD5E1" stroke-width="1.4"/>
                                    </g>
                                </defs>

                                <g clip-path="url(#arcmove-board-clip)">
                                    {{-- 8x8 Squares --}}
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
                                                fill="{{ $isLight ? '#DBEAFE' : '#2563EB' }}"
                                            />
                                        @endfor
                                    @endfor

                                    {{-- Subtle Last Move Highlight (c7 -> c5) --}}
                                    <rect x="80" y="40" width="40" height="40" fill="#38BDF8" fill-opacity="0.35" />
                                    <rect x="80" y="120" width="40" height="40" fill="#38BDF8" fill-opacity="0.35" />

                                    {{-- Rank Coordinates (8-1) on File a --}}
                                    @for ($row = 0; $row < 8; $row++)
                                        <text
                                            x="3"
                                            y="{{ $row * 40 + 11 }}"
                                            font-size="8.5"
                                            font-weight="700"
                                            font-family="Inter, sans-serif"
                                            fill="{{ $row % 2 === 0 ? '#1D4ED8' : '#DBEAFE' }}"
                                            opacity="0.85"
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
                                            fill="{{ $col % 2 === 0 ? '#DBEAFE' : '#1D4ED8' }}"
                                            opacity="0.85"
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

                                    {{-- Arrow #3 (Opsi Taktis 74% - Amber, Uniform Width): Qd2 -> a5 --}}
                                    <path
                                        d="M 134 254 L 30 150"
                                        fill="none"
                                        stroke="#F59E0B"
                                        stroke-width="5.5"
                                        stroke-linecap="round"
                                        opacity="0.92"
                                        marker-end="url(#arrow-tactic-amber)"
                                    />
                                    <rect x="43" y="172" width="34" height="17" rx="8" fill="#F59E0B" stroke="#0F172A" stroke-width="1.4" />
                                    <text x="60" y="180.5" text-anchor="middle" dominant-baseline="central" font-size="9.5" font-weight="700" font-family="Inter, sans-serif" fill="#0F172A">74%</text>

                                    {{-- Arrow #2 (Alternatif 86% - Emerald Green, Uniform Width): Bc4 -> f7 --}}
                                    <path
                                        d="M 106 174 L 210 70"
                                        fill="none"
                                        stroke="#10B981"
                                        stroke-width="5.5"
                                        stroke-linecap="round"
                                        opacity="0.92"
                                        marker-end="url(#arrow-alt-green)"
                                    />
                                    <rect x="163" y="95" width="34" height="17" rx="8" fill="#059669" stroke="#0F172A" stroke-width="1.4" />
                                    <text x="180" y="103.5" text-anchor="middle" dominant-baseline="central" font-size="9.5" font-weight="700" font-family="Inter, sans-serif" fill="#FFFFFF">86%</text>

                                    {{-- Arrow #1 (Terbaik 98% - Electric Sky Blue, Uniform Width, L-shaped Knight jump): Nf3 -> g5 --}}
                                    <path
                                        d="M 220 220 L 260 220 L 260 152"
                                        fill="none"
                                        stroke="#38BDF8"
                                        stroke-width="5.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        opacity="0.95"
                                        marker-end="url(#arrow-best-blue)"
                                    />
                                    <rect x="243" y="176" width="34" height="17" rx="8" fill="#38BDF8" stroke="#0F172A" stroke-width="1.4" />
                                    <text x="260" y="184.5" text-anchor="middle" dominant-baseline="central" font-size="9.5" font-weight="700" font-family="Inter, sans-serif" fill="#0F172A">98%</text>
                                </g>
                            </svg>
                        </div>

                        {{-- Card Footer: Mini Legend --}}
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-800 pt-3 text-[11px] font-medium text-slate-300 sm:mt-3.5 sm:text-xs">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-sky-400"></span>
                                98% Terbaik
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                86% Alternatif
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                                74% Opsi Taktis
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
                        Setiap kali bidak berpindah, ArcMove langsung membaca posisi terbaru dan memperbarui panah langkah di layar.
                    </p>
                    <ul class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm text-slate-700">
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Panah tetap menempel rapi hingga posisi papan berubah</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Praktis tanpa perlu menekan tombol berulang kali</span>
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
                        Cukup ketuk tombol mengambang satu kali untuk melihat 3 panah rekomendasi beserta akurasinya kapan pun Anda mau.
                    </p>
                    <ul class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm text-slate-700">
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-sky-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Lebih bersih dan sangat responsif</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-sky-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Kendali penuh di setiap giliran analisis</span>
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
                    Pembayaran otomatis via QRIS, e-Wallet, dan Virtual Account. License Key &amp; tautan unduh aplikasi langsung aktif begitu pembayaran lunas.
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
                    <h3 class="mt-4 text-base font-semibold text-slate-900">Pasang &amp; Aktivasi di Android</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Aktifkan izin <em>Install Unknown Apps</em> di HP Android Anda, pasang aplikasi ArcMove, lalu tempel License Key untuk langsung mulai menganalisis.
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
                    Informasi perangkat yang didukung, kebijakan lisensi 1 perangkat, dan prosedur Reset Device.
                </p>
            </div>

            @php
               $faqs = [
    [
        'q' => 'Apa spesifikasi minimum HP Android untuk menjalankan ArcMove?',
        'a' => 'ArcMove mendukung sebagian besar HP Android modern (Android 8.0 ke atas, 64-bit) dan tidak memerlukan akses root. Aplikasi dirancang ringan sehingga proses analisis berjalan cepat langsung di perangkat Anda.',
    ],
    [
        'q' => 'Kapan License Key saya terima dan kapan masa aktifnya mulai dihitung?',
        'a' => 'Begitu pembayaran lunas terverifikasi otomatis, License Key dan tautan unduh aplikasi langsung muncul di halaman pesanan sekaligus dikirim ke email Anda dalam hitungan detik. Masa aktif lisensi baru mulai dihitung saat aktivasi pertama di HP Android Anda, bukan saat transaksi selesai.',
    ],
    [
        'q' => 'Apa perbedaan Mode 1 (Otomatis) dan Mode 2 (Manual 1-Ketuk)?',
        'a' => 'Mode 1 memantau perubahan posisi bidak di layar secara otomatis dan menampilkan hingga 3 panah rekomendasi langkah terbaik beserta persentase akurasinya. Mode 2 bekerja dengan satu ketukan pada tombol mengambang kapan pun Anda ingin memindai posisi papan lebih ringan dan responsif. Kedua mode terbuka penuh di semua paket.',
    ],
    [
        'q' => 'Apakah 1 License Key bisa digunakan di lebih dari satu perangkat?',
        'a' => 'Setiap 1 License Key hanya berlaku untuk 1 perangkat Android. Jika Anda perlu memasang ulang aplikasi di HP yang sama, Anda tetap dapat melakukan aktivasi ulang menggunakan License Key yang sama secara otomatis.',
    ],
    [
        'q' => 'Bagaimana jika saya berganti HP (Reset Device)?',
        'a' => 'Jika Anda berganti HP Android, cukup hubungi tim dukungan resmi kami melalui WhatsApp atau Email dengan menyertakan Nomor Pesanan dan License Key Anda. Admin akan melakukan Reset Device agar key dapat diaktifkan di HP baru dengan sisa masa aktif tetap utuh.',
    ],
    [
        'q' => 'Apakah aplikasi tetap bisa digunakan tanpa koneksi internet?',
        'a' => 'Ya. Setelah aktivasi berhasil, status lisensi tersimpan aman di perangkat sehingga seluruh fitur analisis tetap berjalan penuh secara offline hingga 48 jam sebelum memerlukan verifikasi ulang singkat melalui internet.',
    ],
    [
        'q' => 'Bagaimana cara memasang aplikasi dan mengunduh pembaruan versi terbaru?',
        'a' => 'Buka file aplikasi (APK) yang Anda unduh dari halaman pesanan, aktifkan izin "Install Unknown Apps" (Pasang Aplikasi Tidak Dikenal) di pengaturan HP bila diminta, lalu lanjutkan instalasi. Anda dapat membuka halaman Cek Pesanan kapan saja untuk melihat kembali License Key dan mengunduh rilis versi terbaru.',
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
