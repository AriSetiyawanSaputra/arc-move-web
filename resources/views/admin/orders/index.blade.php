@extends('layouts.admin')

@section('title', 'Manajemen Pesanan — ArcMove Admin')
@section('page_title', 'Manajemen Pesanan')

@section('content')
    <div class="card">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="grid gap-3 sm:grid-cols-12">
            <div class="sm:col-span-6">
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] }}"
                    placeholder="Cari Order Code, email, WhatsApp, atau nama pembeli..."
                    class="input-field"
                >
            </div>
            <div class="sm:col-span-4">
                <select name="status" class="input-field">
                    <option value="">Semua Status Transaksi</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Pending</option>
                    <option value="paid" @selected($filters['status'] === 'paid')>Paid (Lunas)</option>
                    <option value="expired" @selected($filters['status'] === 'expired')>Expired</option>
                    <option value="failed" @selected($filters['status'] === 'failed')>Failed</option>
                    <option value="refunded" @selected($filters['status'] === 'refunded')>Refunded</option>
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-2">
                <button type="submit" class="btn-secondary flex-1">Filter</button>
                @if ($filters['search'] || $filters['status'])
                    <a href="{{ route('admin.orders.index') }}" class="btn-secondary px-3">Reset</a>
                @endif
            </div>
        </form>

        {{-- Mobile Order Cards --}}
        <div class="mt-5 space-y-3 md:hidden">
            @forelse ($orders as $order)
                @php
                    $badgeClass = match ($order->status) {
                        \App\Models\Order::STATUS_PAID => 'badge-success',
                        \App\Models\Order::STATUS_PENDING => 'badge-pending',
                        \App\Models\Order::STATUS_EXPIRED => 'badge-expired',
                        default => 'badge-danger',
                    };
                    $deleteConfirm = $order->license
                        ? "PERINGATAN: Hapus permanen pesanan {$order->order_code} (status: {$order->status}) beserta License Key {$order->license->license_key}? Lisensi terkait juga akan terhapus dan tidak bisa dipakai lagi."
                        : "Hapus permanen pesanan {$order->order_code} (status: {$order->status})?";
                @endphp
                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('admin.orders.show', $order) }}" class="break-all font-mono text-xs font-bold text-blue-700 hover:underline">
                                {{ $order->order_code }}
                            </a>
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                {{ $order->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                            </p>
                        </div>
                        <span class="{{ $badgeClass }} shrink-0">{{ ucfirst($order->status) }}</span>
                    </div>

                    <div class="mt-2.5 space-y-1 border-t border-slate-200/80 pt-2.5 text-xs">
                        <p class="font-semibold text-slate-900">{{ $order->buyer_name ?: 'Guest' }}</p>
                        <p class="truncate text-slate-600">{{ $order->buyer_email }}</p>
                        <p class="font-mono text-slate-500">{{ $order->buyer_whatsapp }}</p>
                    </div>

                    <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-slate-200/80 pt-2.5 text-xs">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $order->package?->name }}</p>
                            @if ($order->isPaid())
                                @if ($order->email_sent_at)
                                    <span class="text-[11px] text-emerald-700">Email terkirim</span>
                                @elseif ($order->email_error)
                                    <span class="text-[11px] font-medium text-rose-600">SMTP Gagal</span>
                                @else
                                    <span class="text-[11px] text-amber-600">Email belum terkirim</span>
                                @endif
                            @endif
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-slate-900">Rp {{ number_format($order->amount_idr, 0, ',', '.') }}</p>
                            @if ($order->payment_type)
                                <p class="text-[11px] uppercase text-slate-400">{{ $order->payment_type }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-200/80 pt-3">
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn-secondary w-full py-2 text-center text-xs">
                            Detail
                        </a>
                        <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from($deleteConfirm) }})">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger w-full py-2 text-xs">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">Belum ada pesanan yang cocok.</p>
            @endforelse
        </div>

        {{-- Desktop Orders Table --}}
        <div class="mt-6 hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead>
                    <tr class="text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <th class="pb-3 pr-4">Nomor Pesanan</th>
                        <th class="pb-3 pr-4">Pembeli</th>
                        <th class="pb-3 pr-4">Paket &amp; Nominal</th>
                        <th class="pb-3 pr-4">Status &amp; Email</th>
                        <th class="pb-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($orders as $order)
                        @php
                            $badgeClass = match ($order->status) {
                                \App\Models\Order::STATUS_PAID => 'badge-success',
                                \App\Models\Order::STATUS_PENDING => 'badge-pending',
                                \App\Models\Order::STATUS_EXPIRED => 'badge-expired',
                                default => 'badge-danger',
                            };
                        @endphp
                        <tr>
                            <td class="py-4 pr-4">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-xs font-bold text-blue-700 hover:underline">
                                    {{ $order->order_code }}
                                </a>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $order->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </p>
                            </td>

                            <td class="py-4 pr-4">
                                <p class="text-xs font-semibold text-slate-900">{{ $order->buyer_name ?: 'Guest' }}</p>
                                <p class="text-xs text-slate-600">{{ $order->buyer_email }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ $order->buyer_whatsapp }}</p>
                            </td>

                            <td class="py-4 pr-4">
                                <p class="text-xs font-semibold text-slate-900">{{ $order->package?->name }}</p>
                                <p class="text-xs font-medium text-slate-700">Rp {{ number_format($order->amount_idr, 0, ',', '.') }}</p>
                                @if ($order->payment_type)
                                    <p class="text-xs uppercase text-slate-400">{{ $order->payment_type }}</p>
                                @endif
                            </td>

                            <td class="py-4 pr-4">
                                <span class="{{ $badgeClass }}">{{ ucfirst($order->status) }}</span>
                                @if ($order->isPaid())
                                    <div class="mt-1">
                                        @if ($order->email_sent_at)
                                            <span class="text-xs text-emerald-700">Email terkirim</span>
                                        @elseif ($order->email_error)
                                            <span class="text-xs font-medium text-rose-600">SMTP Gagal</span>
                                        @else
                                            <span class="text-xs text-amber-600">Email belum terkirim</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td class="py-4 text-right whitespace-nowrap">
                                @php
                                    $deleteConfirm = $order->license
                                        ? "PERINGATAN: Hapus permanen pesanan {$order->order_code} (status: {$order->status}) beserta License Key {$order->license->license_key}? Lisensi terkait juga akan terhapus dan tidak bisa dipakai lagi."
                                        : "Hapus permanen pesanan {$order->order_code} (status: {$order->status})?";
                                @endphp
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="btn-secondary px-3 py-1.5 text-xs">
                                        Detail
                                    </a>
                                    <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from($deleteConfirm) }})">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger px-3 py-1.5 text-xs">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-sm text-slate-500">Belum ada pesanan yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $orders->links() }}
        </div>
    </div>
@endsection
