@extends('layouts.public')

@section('title', 'ArcMove — Aplikasi Analisis Papan Catur & Pelatih Evaluasi Langkah Berbasis Engine Stockfish')

@section('content')
    {{-- Hero Section --}}
    <section class="relative overflow-hidden bg-slate-950 text-white">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
            <div class="grid items-center gap-12 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <span class="inline-flex items-center gap-2 rounded-full bg-emerald-500/10 px-3.5 py-1 text-xs font-semibold text-emerald-400 ring-1 ring-inset ring-emerald-500/30">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        ArcMove Android v{{ $latestRelease?->version_name ?? '2.0' }} &bull; Engine Stockfish ARM64
                    </span>

                    <h1 class="mt-5 text-3xl font-bold tracking-tight text-white sm:text-5xl">
                        Analisis Papan Catur &amp; Pelatih Evaluasi Langkah Presisi di Android
                    </h1>

                    <p class="mt-5 text-base leading-relaxed text-slate-300 sm:text-lg">
                        Tingkatkan pemahaman taktik dan akurasi langkah Anda dengan <strong class="text-white">engine Stockfish lokal ARM64</strong> langsung di perangkat Android. Bekerja tanpa root, mendukung mode offline hingga 48 jam, dengan pengiriman License Key &amp; file APK secara instan.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="#harga" class="btn-primary px-6 py-3.5 text-base">
                            Pilih Paket Lisensi
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                        <a href="{{ route('order.lookup.show') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-3.5 text-base font-semibold text-slate-200 ring-1 ring-inset ring-slate-700 transition hover:bg-slate-800 hover:text-white">
                            Cek Pesanan Saya
                        </a>
                    </div>

                    <dl class="mt-10 grid grid-cols-2 gap-4 border-t border-slate-800 pt-8 sm:grid-cols-4">
                        <div>
                            <dt class="text-xs uppercase tracking-wider text-slate-400">Arsitektur</dt>
                            <dd class="mt-1 text-sm font-semibold text-white">Android ARM64</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wider text-slate-400">Akses Root</dt>
                            <dd class="mt-1 text-sm font-semibold text-emerald-400">Tanpa Root</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wider text-slate-400">Mode Offline</dt>
                            <dd class="mt-1 text-sm font-semibold text-white">Hingga 48 Jam</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wider text-slate-400">Pengiriman</dt>
                            <dd class="mt-1 text-sm font-semibold text-white">Instan 24/7</dd>
                        </div>
                    </dl>
                </div>

                {{-- Visual Preview Card --}}
                <div class="lg:col-span-5">
                    <div class="rounded-2xl bg-slate-900 p-6 shadow-2xl ring-1 ring-slate-800">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Engine Stockfish Lokal</p>
                                <p class="mt-0.5 text-sm font-semibold text-white">Evaluasi Posisi Real-Time</p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2.5 py-0.5 font-mono text-xs font-semibold text-emerald-400 ring-1 ring-emerald-500/30">
                                +1.42
                            </span>
                        </div>

                        <div class="mt-5 space-y-3">
                            <div class="rounded-xl bg-slate-950 p-4 ring-1 ring-slate-800">
                                <div class="flex items-center justify-between text-xs text-slate-400">
                                    <span>Kandidat Langkah Utama (Depth 22)</span>
                                    <span class="font-mono text-emerald-400">128 ms</span>
                                </div>
                                <p class="mt-2 font-mono text-base font-semibold text-white">
                                    1. Nf3 d5 2. d4 Nf6 3. c4 e6
                                </p>
                                <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-800">
                                    <div class="h-full w-3/4 rounded-full bg-emerald-500"></div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-xl bg-slate-950 p-3.5 ring-1 ring-slate-800">
                                    <p class="text-xs text-slate-400">Lisensi Ed25519</p>
                                    <p class="mt-1 font-mono text-xs font-semibold text-emerald-400">VERIFIED OFFLINE</p>
                                </div>
                                <div class="rounded-xl bg-slate-950 p-3.5 ring-1 ring-slate-800">
                                    <p class="text-xs text-slate-400">Semua Fitur</p>
                                    <p class="mt-1 text-xs font-semibold text-white">Akses Penuh (FULL)</p>
                                </div>
                            </div>
                        </div>

                        <p class="mt-5 text-xs leading-relaxed text-slate-400">
                            Seluruh perhitungan engine dijalankan secara lokal pada prosesor ARM64 perangkat Anda untuk latensi rendah dan efisiensi baterai.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features & Mode 1 / Mode 2 Section --}}
    <section id="fitur" class="py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Dua Mode Evaluasi untuk Latihan Catur yang Terstruktur
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                    Dirancang sebagai pendamping belajar dan analisis posisi catur yang cepat, stabil, dan mudah digunakan di perangkat Android non-root.
                </p>
            </div>

            <div class="mt-12 grid gap-6 md:grid-cols-2">
                <div class="card">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/20">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5 14.25 2.25 12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" />
                        </svg>
                    </div>
                    <span class="mt-5 inline-flex text-xs font-semibold uppercase tracking-wider text-emerald-700">Mode 1</span>
                    <h3 class="mt-1 text-lg font-semibold text-slate-900 sm:text-xl">
                        Analisis Papan &amp; Evaluasi Langkah Real-Time
                    </h3>
                    <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                        Mengevaluasi struktur posisi papan catur secara langsung menggunakan engine <strong>Stockfish ARM64</strong> lokal. Menampilkan bilah evaluasi (<em>evaluation bar</em>), kedalaman kalkulasi, serta variasi lanjutan untuk memahami keunggulan taktis setiap langkah.
                    </p>
                </div>

                <div class="card">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-600/20">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" />
                        </svg>
                    </div>
                    <span class="mt-5 inline-flex text-xs font-semibold uppercase tracking-wider text-sky-700">Mode 2</span>
                    <h3 class="mt-1 text-lg font-semibold text-slate-900 sm:text-xl">
                        Pelatih Tinjauan Taktik &amp; Dukungan Offline 48 Jam
                    </h3>
                    <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                        Ideal untuk meninjau ulang permainan, membandingkan alternatif pembukaan maupun akhir permainan, dan berlatih di mana saja. Sertifikat lisensi bertanda tangan kriptografi <strong>Ed25519</strong> menjaga aplikasi tetap aktif hingga 48 jam saat perangkat tidak terhubung internet.
                    </p>
                </div>
            </div>

            <div class="mt-6 grid gap-6 sm:grid-cols-3">
                <div class="card">
                    <h4 class="text-base font-semibold text-slate-900">100% Tanpa Root</h4>
                    <p class="mt-2 text-sm text-slate-600">
                        Cukup unduh file APK resmi dari halaman pesanan Anda dan pasang pada perangkat Android ARM64 standar.
                    </p>
                </div>
                <div class="card">
                    <h4 class="text-base font-semibold text-slate-900">Akses Penuh Tanpa Batasan Fitur</h4>
                    <p class="mt-2 text-sm text-slate-600">
                        Seluruh paket memberikan akses fitur aplikasi yang sama lengkapnya—perbedaan hanya pada durasi masa aktif lisensi.
                    </p>
                </div>
                <div class="card">
                    <h4 class="text-base font-semibold text-slate-900">Masa Aktif Adil &amp; Transparan</h4>
                    <p class="mt-2 text-sm text-slate-600">
                        Durasi lisensi baru mulai dihitung pada saat aktivasi pertama kali di perangkat Android Anda, bukan saat pembelian.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Dynamic Pricing Section --}}
    <section id="harga" class="border-y border-slate-200 bg-white py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Pilih Paket Lisensi ArcMove
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                    Pembayaran otomatis via QRIS, e-Wallet, dan Virtual Account Midtrans. License Key &amp; tautan unduhan APK langsung aktif setelah pembayaran lunas.
                </p>
            </div>

            <div class="mt-12 grid gap-6 lg:grid-cols-3">
                @forelse ($packages as $package)
                    @php
                        $isPopular = $package->badge_text && str_contains(strtolower($package->badge_text), 'populer');
                    @endphp
                    <div class="{{ $isPopular ? 'card-highlighted' : 'card' }} flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-lg font-semibold text-slate-900">{{ $package->name }}</h3>
                                @if ($package->badge_text)
                                    <span class="{{ $package->is_lifetime ? 'badge-info' : 'badge-success' }}">
                                        {{ $package->badge_text }}
                                    </span>
                                @endif
                            </div>

                            <div class="mt-5 flex items-baseline gap-1.5">
                                <span class="text-3xl font-bold tracking-tight text-slate-900">
                                    {{ $package->formattedPrice() }}
                                </span>
                                <span class="text-sm text-slate-500">
                                    {{ $package->is_lifetime ? '/ sekali bayar' : "/ {$package->duration_days} hari" }}
                                </span>
                            </div>

                            <ul class="mt-6 space-y-3 text-sm text-slate-600">
                                @foreach (($package->features_json ?? []) as $feature)
                                    <li class="flex items-start gap-2.5">
                                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="mt-8">
                            <a href="{{ route('checkout.show', $package) }}" class="{{ $isPopular ? 'btn-primary' : 'btn-secondary' }} w-full py-3 text-center">
                                Beli {{ $package->name }}
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">
                        Belum ada paket lisensi aktif saat ini.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 3-Step Activation Guide --}}
    <section id="cara-aktivasi" class="py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Cara Pembelian &amp; Aktivasi dalam 3 Langkah
                </h2>
                <p class="mt-3 text-sm text-slate-600 sm:text-base">
                    Tidak perlu membuat akun. Cukup masukkan Email &amp; WhatsApp aktif saat checkout.
                </p>
            </div>

            <div class="mt-12 grid gap-6 md:grid-cols-3">
                <div class="card">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-950 font-mono text-sm font-bold text-emerald-400">01</span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">Checkout &amp; Bayar via Midtrans</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Pilih durasi paket, isi Email dan WhatsApp aktif, lalu selesaikan pembayaran melalui QRIS, GoPay, Dana, ShopeePay, atau Virtual Account.
                    </p>
                </div>

                <div class="card">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-950 font-mono text-sm font-bold text-emerald-400">02</span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">Terima License Key &amp; File APK</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Begitu pembayaran lunas, License Key (<span class="font-mono text-xs text-slate-800">ARCM-XXXX-XXXX-XXXX</span>) dan tombol unduh APK langsung tampil di halaman pesanan serta dikirim ke email Anda.
                    </p>
                </div>

                <div class="card">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-950 font-mono text-sm font-bold text-emerald-400">03</span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">Pasang &amp; Aktivasi di Android</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Aktifkan izin <em>Install Unknown Apps</em> di HP Android ARM64 Anda, pasang APK ArcMove, lalu tempel License Key untuk mengaktifkan aplikasi.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Interactive FAQ Accordion (Alpine.js) --}}
    <section id="faq" class="border-t border-slate-200 bg-white py-16 sm:py-24">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8" x-data="{ openItem: 0 }">
            <div class="text-center">
                <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Pertanyaan yang Sering Diajukan (FAQ)
                </h2>
                <p class="mt-3 text-sm text-slate-600 sm:text-base">
                    Informasi teknis perangkat, kebijakan lisensi 1 perangkat, dan prosedur Reset Device.
                </p>
            </div>

            @php
                $faqs = [
                    [
                        'q' => 'Apa spesifikasi minimum perangkat Android untuk ArcMove?',
                        'a' => 'ArcMove dirancang khusus untuk perangkat Android berarsitektur ARM64 (64-bit) dengan Android 8.0 ke atas dan tidak memerlukan akses root. Engine Stockfish berjalan langsung secara lokal di perangkat Anda.',
                    ],
                    [
                        'q' => 'Apakah 1 License Key bisa digunakan di lebih dari satu perangkat?',
                        'a' => 'Setiap 1 License Key hanya terikat pada 1 perangkat Android (penguncian 1 perangkat). Jika Anda menginstal ulang aplikasi pada HP yang sama, Anda dapat melakukan aktivasi ulang dengan License Key yang sama secara otomatis.',
                    ],
                    [
                        'q' => 'Bagaimana jika saya berganti HP (Reset Device)?',
                        'a' => 'Apabila Anda berganti perangkat Android, cukup hubungi tim dukungan resmi kami melalui WhatsApp atau Email dengan menyertakan Nomor Pesanan dan License Key Anda. Admin akan melakukan Reset Device agar key dapat diaktifkan pada perangkat baru Anda dengan sisa masa aktif tetap utuh.',
                    ],
                    [
                        'q' => 'Apakah aplikasi tetap bisa digunakan tanpa koneksi internet?',
                        'a' => 'Ya. Setelah aktivasi atau verifikasi online berhasil, aplikasi menerima sertifikat offline bertanda tangan Ed25519 yang memungkinkan penggunaan penuh secara offline hingga 48 jam sebelum perlu verifikasi ulang singkat.',
                    ],
                    [
                        'q' => 'Bagaimana cara menginstal file APK dan mengunduh pembaruan versi terbaru?',
                        'a' => 'Buka file APK dari halaman pesanan Anda, izinkan opsi "Install Unknown Apps" pada pengaturan Android bila diminta, lalu lanjutkan instalasi. Anda dapat membuka kembali halaman Cek Pesanan kapan saja untuk melihat License Key dan mengunduh pembaruan APK terbaru.',
                    ],
                ];
            @endphp

            <div class="mt-10 divide-y divide-slate-200 rounded-2xl bg-white ring-1 ring-slate-200">
                @foreach ($faqs as $index => $faq)
                    <div class="p-5 sm:p-6">
                        <button
                            type="button"
                            @click="openItem = openItem === {{ $index }} ? null : {{ $index }}"
                            class="flex w-full items-center justify-between gap-4 text-left"
                        >
                            <span class="text-sm font-semibold text-slate-900 sm:text-base">{{ $faq['q'] }}</span>
                            <svg
                                :class="openItem === {{ $index }} ? 'rotate-180 text-emerald-600' : 'text-slate-400'"
                                class="h-5 w-5 shrink-0 transition-transform duration-200"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                                stroke="currentColor"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                        <div x-show="openItem === {{ $index }}" x-cloak class="mt-3 text-sm leading-relaxed text-slate-600">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
