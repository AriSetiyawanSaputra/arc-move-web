@extends('layouts.public')

@section('title', "Pesanan {$order->order_code} — ArcMove")
@section('meta_robots', 'noindex, nofollow')

@push('head')
    @if ($order->isPending() && config('midtrans.client_key'))
        <script src="{{ config('midtrans.snap_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    @php
        $badgeClass = match ($order->status) {
            \App\Models\Order::STATUS_PAID => 'badge-success',
            \App\Models\Order::STATUS_PENDING => 'badge-pending',
            \App\Models\Order::STATUS_EXPIRED => 'badge-expired',
            default => 'badge-danger',
        };

        $statusLabel = match ($order->status) {
            \App\Models\Order::STATUS_PAID => 'Pembayaran Lunas',
            \App\Models\Order::STATUS_PENDING => 'Menunggu Pembayaran',
            \App\Models\Order::STATUS_EXPIRED => 'Kedaluwarsa',
            \App\Models\Order::STATUS_FAILED => 'Gagal / Dibatalkan',
            \App\Models\Order::STATUS_REFUNDED => 'Dana Dikembalikan (Refund)',
            default => ucfirst($order->status),
        };
    @endphp

    <div
        class="hero-enter mx-auto max-w-2xl px-4 py-6 sm:px-6 sm:py-10"
        @if ($order->isPending())
            x-data="{
                pollInterval: null,
                checking: false,
                checkFeedback: '',
                init() {
                    this.pollInterval = setInterval(() => this.checkStatus(false), 5000);
                },
                async checkStatus(manual = false) {
                    if (manual) {
                        this.checking = true;
                        this.checkFeedback = '';
                    }
                    try {
                        const url = '{{ route('order.status', $order->access_token) }}' + (manual ? '?sync=1' : '');
                        const res = await fetch(url, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data.status && data.status !== 'pending') {
                            clearInterval(this.pollInterval);
                            window.location.reload();
                            return;
                        }
                        if (manual) {
                            this.checkFeedback = 'Pembayaran belum terkonfirmasi lunas oleh Midtrans. Coba lagi beberapa saat setelah transaksi selesai.';
                        }
                    } catch {
                        if (manual) {
                            this.checkFeedback = 'Gagal memeriksa status. Silakan coba kembali.';
                        }
                    } finally {
                        if (manual) {
                            this.checking = false;
                        }
                    }
                },
                payNow() {
                    if (window.snap && @js($order->midtrans_snap_token)) {
                        window.snap.pay(@js($order->midtrans_snap_token), {
                            onSuccess: () => this.checkStatus(true),
                            onPending: () => this.checkStatus(true),
                            onError: () => {},
                            onClose: () => this.checkStatus(true),
                        });
                    }
                }
            }"
        @endif
    >
        <div class="space-y-6">
            {{-- Order Header Summary --}}
            <div class="card">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-5">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Nomor Pesanan</p>
                        <h1 class="mt-1 font-mono text-lg font-bold tracking-tight text-slate-900 sm:text-xl">
                            {{ $order->order_code }}
                        </h1>
                    </div>
                    <span class="{{ $badgeClass }}">{{ $statusLabel }}</span>
                </div>

                <dl class="mt-5 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-slate-500">Paket Lisensi</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $order->package?->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Total Pembayaran</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">Rp {{ number_format($order->amount_idr, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Email Pembeli</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $order->buyer_email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Waktu Pesanan</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $order->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd>
                    </div>
                </dl>
            </div>

            {{-- State: PENDING --}}
            @if ($order->isPending())
                <div class="card border-amber-200 bg-amber-50/40">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                            <svg class="h-5 w-5 animate-pulse" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </span>
                        <div class="flex-1">
                            <h2 class="text-base font-semibold text-slate-900">Menunggu Konfirmasi Pembayaran</h2>
                            <p class="mt-1 text-sm text-slate-600">
                                Halaman ini memantau status pembayaran secara otomatis setiap 5 detik. Begitu pembayaran Anda terkonfirmasi lunas, License Key, tombol unduh aplikasi, dan panduan penggunaan PDF akan langsung muncul di sini.
                            </p>

                            <div class="mt-4 flex flex-wrap items-center gap-3">
                                @if ($order->midtrans_snap_token)
                                    <button type="button" @click="payNow()" class="btn-primary">
                                        Lanjutkan Pembayaran
                                    </button>
                                @endif
                                <button type="button" @click="checkStatus(true)" :disabled="checking" class="btn-secondary">
                                    <span x-text="checking ? 'Memeriksa...' : 'Cek Status Pembayaran'">Cek Status Pembayaran</span>
                                </button>
                            </div>
                            <p x-show="checkFeedback" x-cloak x-text="checkFeedback" class="mt-3 text-xs text-amber-800"></p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- State: PAID --}}
            @if ($order->isPaid())
                @if ($order->license && ! $order->license->isRevoked())
                    {{-- License Key Card --}}
                    <div class="card" x-data="copyText(@js($order->license->license_key))">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="badge-success">Lisensi Aktif</span>
                                <h2 class="mt-2 text-lg font-semibold text-slate-900">License Key ArcMove Anda</h2>
                            </div>
                            <button type="button" @click="copy()" class="btn-secondary">
                                <span x-text="copied ? 'Tersalin!' : 'Salin Key'">Salin Key</span>
                            </button>
                        </div>

                        <div class="license-key-box mt-4 flex items-center justify-between gap-4 select-all">
                            <span class="break-all">{{ $order->license->license_key }}</span>
                        </div>

                        <div class="mt-4 flex items-start gap-3 rounded-xl bg-blue-50 p-3.5 text-xs leading-relaxed text-blue-900 ring-1 ring-inset ring-blue-600/20">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                            <p>
                                <strong>Pengingat:</strong> Key Lisensi Anda juga telah dikirim ke email <strong>{{ $order->buyer_email }}</strong> beserta akses halaman Cek Pesanan. <strong>1 License Key berlaku untuk 1 Android + 1 Windows</strong>, dan masa aktif baru mulai berjalan sejak aktivasi pertama di perangkat Anda.
                            </p>
                        </div>
                    </div>

                    {{-- Download Aplikasi (Android & Windows) & Panduan PDF Card --}}
                    <div class="card">
                        <h2 class="text-lg font-semibold text-slate-900">Download Aplikasi &amp; Panduan Penggunaan</h2>

                        {{-- Side-by-side Download Buttons --}}
                        <div class="mt-4 grid gap-3 {{ $latestWindowsRelease ? 'sm:grid-cols-2' : '' }}">
                            @if ($latestRelease)
                                <a href="{{ route('order.download', $order->access_token) }}" class="btn-primary w-full justify-center py-3 text-center">
                                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                    </svg>
                                    Download ArcMove Android (.apk)
                                </a>
                            @endif

                            @if ($latestWindowsRelease)
                                <a href="{{ route('order.download.windows', $order->access_token) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-center text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800">
                                    <svg class="h-5 w-5 shrink-0 text-sky-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                    </svg>
                                    Download ArcMove Windows (.exe)
                                </a>
                            @endif
                        </div>

                        @if ($latestWindowsRelease)
                            <div class="mt-3 rounded-xl bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-900 ring-1 ring-inset ring-amber-600/20">
                                <strong>Catatan Windows:</strong> Jika muncul pop-up <em>Windows protected your PC</em> (SmartScreen), klik <strong>More info</strong> lalu <strong>Run anyway</strong>.
                            </div>
                        @endif

                        {{-- Release Metadata Details --}}
                        <div class="mt-4 space-y-3">
                            @if ($latestRelease)
                                <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-semibold text-slate-900">
                                            ArcMove Android v{{ $latestRelease->version_name }}
                                            <span class="ml-1.5 badge-info">ARM64 &bull; Non-Root</span>
                                        </p>
                                        <span class="text-xs text-slate-500">Ukuran: {{ $latestRelease->formattedFileSize() }}</span>
                                    </div>

                                    @if ($latestRelease->sha256_checksum)
                                        <div class="mt-3 border-t border-slate-200 pt-3" x-data="copyText(@js($latestRelease->sha256_checksum))">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-medium uppercase tracking-wider text-slate-500">SHA-256 Checksum (Android)</span>
                                                <button type="button" @click="copy()" class="text-xs font-semibold text-blue-700 hover:text-blue-800" x-text="copied ? 'Tersalin!' : 'Salin Checksum'">
                                                    Salin Checksum
                                                </button>
                                            </div>
                                            <p class="mt-1 break-all font-mono text-xs text-slate-600">{{ $latestRelease->sha256_checksum }}</p>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                    File rilis APK terbaru sedang disiapkan oleh administrator. Silakan muat ulang halaman ini beberapa saat lagi atau hubungi tim dukungan.
                                </div>
                            @endif

                            @if ($latestWindowsRelease)
                                <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-semibold text-slate-900">
                                            ArcMove Windows v{{ $latestWindowsRelease->version_name }}
                                            <span class="ml-1.5 badge-brand">Windows 10/11 &bull; 64-bit</span>
                                        </p>
                                        @if ($latestWindowsRelease->file_size_bytes)
                                            <span class="text-xs text-slate-500">Ukuran: {{ $latestWindowsRelease->formattedFileSize() }}</span>
                                        @endif
                                    </div>

                                    @if ($latestWindowsRelease->sha256_checksum)
                                        <div class="mt-3 border-t border-slate-200 pt-3" x-data="copyText(@js($latestWindowsRelease->sha256_checksum))">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-medium uppercase tracking-wider text-slate-500">SHA-256 Checksum (Windows)</span>
                                                <button type="button" @click="copy()" class="text-xs font-semibold text-blue-700 hover:text-blue-800" x-text="copied ? 'Tersalin!' : 'Salin Checksum'">
                                                    Salin Checksum
                                                </button>
                                            </div>
                                            <p class="mt-1 break-all font-mono text-xs text-slate-600">{{ $latestWindowsRelease->sha256_checksum }}</p>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- Usage Guide PDF Download --}}
                        @if ($guidePdf)
                            <div class="mt-4 rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">
                                            Panduan Penggunaan ArcMove
                                            <span class="ml-1.5 badge-brand">PDF</span>
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Panduan & Aturan lengkap penggunaan ArcMove &bull; Ukuran file: {{ $guidePdf['formatted_size'] }}
                                        </p>
                                    </div>
                                    <a href="{{ route('order.guide', $order->access_token) }}" class="btn-secondary">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                        </svg>
                                        Download Panduan PDF
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="card border-rose-200 bg-rose-50/60">
                        <h2 class="text-base font-semibold text-rose-800">Lisensi Tidak Aktif / Dicabut</h2>
                        <p class="mt-1.5 text-sm text-rose-700">
                            Lisensi yang terkait dengan pesanan ini telah dicabut (<em>revoked</em>) sehingga tidak lagi dapat digunakan atau mengunduh file APK. Hubungi tim dukungan resmi jika Anda memerlukan klarifikasi.
                        </p>
                    </div>
                @endif
            @endif

            {{-- State: EXPIRED / FAILED / REFUNDED --}}
            @if (in_array($order->status, [\App\Models\Order::STATUS_EXPIRED, \App\Models\Order::STATUS_FAILED, \App\Models\Order::STATUS_REFUNDED], true))
                <div class="card">
                    <h2 class="text-base font-semibold text-slate-900">Pesanan Tidak Dapat Diproses Lebih Lanjut</h2>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        @if ($order->status === \App\Models\Order::STATUS_EXPIRED)
                            Batas waktu pembayaran untuk pesanan ini telah habis. Anda dapat membuat pesanan baru kapan saja melalui daftar paket.
                        @elseif ($order->status === \App\Models\Order::STATUS_REFUNDED)
                            Pembayaran untuk pesanan ini telah dikembalikan (<em>refund</em>) dan lisensi terkait secara otomatis telah dinonaktifkan.
                        @else
                            Transaksi dibatalkan atau gagal diproses oleh penyedia pembayaran. Silakan buat pesanan baru untuk mencoba kembali.
                        @endif
                    </p>
                    <div class="mt-5">
                        <a href="{{ route('storefront.home') }}#harga" class="btn-primary">
                            Buat Pesanan Baru
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
