@extends('layouts.admin')

@section('title', "Detail Order {$order->order_code} — ArcMove Admin")
@section('page_title', "Detail Pesanan {$order->order_code}")

@section('header_actions')
    <a href="{{ route('admin.orders.index') }}" class="btn-secondary px-2.5 py-1.5 text-xs sm:px-3 sm:py-2">&larr; Daftar</a>
    <form method="POST" action="{{ route('admin.orders.sync-status', $order) }}" class="inline">
        @csrf
        <button type="submit" class="btn-secondary px-2.5 py-1.5 text-xs sm:px-3 sm:py-2">
            Sinkronkan Status
        </button>
    </form>
    <a href="{{ route('order.show', $order->access_token) }}" target="_blank" class="btn-secondary px-2.5 py-1.5 text-xs sm:px-3 sm:py-2">
        Halaman Pembeli &nearr;
    </a>
@endsection

@section('content')
    @php
        $badgeClass = match ($order->status) {
            \App\Models\Order::STATUS_PAID => 'badge-success',
            \App\Models\Order::STATUS_PENDING => 'badge-pending',
            \App\Models\Order::STATUS_EXPIRED => 'badge-expired',
            default => 'badge-danger',
        };
    @endphp

    <div class="grid gap-5 sm:gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-5 sm:space-y-6 lg:col-span-2">
            {{-- Transaction Details --}}
            <div class="card">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-4">
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Nomor Pesanan</p>
                        <p class="mt-0.5 break-all font-mono text-base font-bold text-slate-900 sm:text-lg">{{ $order->order_code }}</p>
                    </div>
                    <span class="{{ $badgeClass }} shrink-0">{{ ucfirst($order->status) }}</span>
                </div>

                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-slate-500">Paket</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $order->package?->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Nominal Pembayaran</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">Rp {{ number_format($order->amount_idr, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Nama Pembeli</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $order->buyer_name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Email Pembeli</dt>
                        <dd class="mt-0.5 break-all text-slate-700">{{ $order->buyer_email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">WhatsApp Pembeli</dt>
                        <dd class="mt-0.5 break-all font-mono text-slate-700">{{ $order->buyer_whatsapp }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Metode Bayar Midtrans</dt>
                        <dd class="mt-0.5 uppercase text-slate-700">{{ $order->payment_type ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Midtrans Transaction ID</dt>
                        <dd class="mt-0.5 break-all font-mono text-xs text-slate-700">{{ $order->midtrans_transaction_id ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Waktu Lunas</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $order->paid_at?->timezone('Asia/Jakarta')->format('d M Y, H:i:s') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Raw Webhook JSON --}}
            <div class="card">
                <h2 class="text-base font-semibold text-slate-900">Raw JSON Webhook Midtrans</h2>
                @if ($order->raw_webhook_payload)
                    <pre class="mt-4 max-h-96 overflow-auto rounded-xl bg-slate-900 p-4 font-mono text-xs leading-relaxed text-sky-300">{{ json_encode($order->raw_webhook_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                @else
                    <p class="mt-3 text-sm text-slate-500">Belum ada payload webhook Midtrans yang tercatat untuk pesanan ini.</p>
                @endif
            </div>
        </div>

        <div class="min-w-0 space-y-5 sm:space-y-6">
            {{-- Linked License Card --}}
            <div class="card">
                <h2 class="text-base font-semibold text-slate-900">Lisensi Terkait</h2>

                @if ($order->license)
                    <div class="mt-4" x-data="copyText(@js($order->license->license_key))">
                        <div class="break-all rounded-xl bg-slate-900 p-3.5 font-mono text-sm font-bold tracking-wider text-sky-400">
                            {{ $order->license->license_key }}
                        </div>
                        <div class="mt-3 flex items-center justify-between text-xs">
                            <span class="text-slate-500">Status: <strong class="text-slate-800 uppercase">{{ $order->license->status }}</strong></span>
                            <button type="button" @click="copy()" class="font-semibold text-blue-700 hover:underline" x-text="copied ? 'Tersalin!' : 'Salin Key'">Salin Key</button>
                        </div>
                        <a href="{{ route('admin.licenses.index', ['search' => $order->license->license_key]) }}" class="btn-secondary mt-4 w-full text-xs">
                            Buka di Manajemen Lisensi
                        </a>
                    </div>
                @else
                    <p class="mt-3 text-sm text-slate-500">Belum ada License Key yang diterbitkan untuk pesanan ini.</p>
                @endif
            </div>

            {{-- Email Status & Resend --}}
            <div class="card">
                <h2 class="text-base font-semibold text-slate-900">Pengiriman Email Key</h2>

                <div class="mt-4 space-y-2 text-sm">
                    @if ($order->email_sent_at)
                        <span class="badge-success">Terkirim</span>
                        <p class="text-xs text-slate-600">
                            Terakhir terkirim: {{ $order->email_sent_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                        </p>
                    @elseif ($order->email_error)
                        <span class="badge-danger">SMTP Error</span>
                        <p class="rounded-lg bg-rose-50 p-2.5 font-mono text-xs text-rose-700 ring-1 ring-inset ring-rose-600/20">
                            {{ $order->email_error }}
                        </p>
                    @else
                        <span class="badge-pending">Belum Terkirim</span>
                    @endif
                </div>

                @if ($order->isPaid() && $order->license)
                    <form method="POST" action="{{ route('admin.orders.resend-email', $order) }}" class="mt-5">
                        @csrf
                        <button type="submit" class="btn-primary w-full py-2.5 text-xs">
                            Kirim Ulang Email Key
                        </button>
                    </form>
                @endif
            </div>

            {{-- Danger Zone: Delete Order & Linked License --}}
            @php
                $deleteConfirm = $order->license
                    ? "PERINGATAN: Hapus permanen pesanan {$order->order_code} (status: {$order->status}) beserta License Key {$order->license->license_key}? Tindakan ini tidak dapat dibatalkan."
                    : "Hapus permanen pesanan {$order->order_code} (status: {$order->status})? Tindakan ini tidak dapat dibatalkan.";
            @endphp
            <div class="card border-rose-200 bg-rose-50/40">
                <h2 class="text-base font-semibold text-rose-800">Hapus Pesanan</h2>
                <p class="mt-2 text-xs leading-relaxed text-rose-700">
                    @if ($order->license)
                        Menghapus pesanan ini akan <strong>menghapus permanen data pesanan sekaligus License Key terkait ({{ $order->license->license_key }})</strong>.
                    @else
                        Menghapus pesanan ini akan menghilangkan riwayat transaksi secara permanen dari database.
                    @endif
                </p>
                <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from($deleteConfirm) }})" class="mt-4">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger w-full py-2.5 text-xs">
                        Hapus Pesanan{{ $order->license ? ' & Lisensi Terkait' : '' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
