@extends('layouts.admin')

@section('title', 'Manajemen Pesanan — ArcMove Admin')
@section('page_title', 'Manajemen Pesanan Midtrans')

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

        <div class="mt-6 overflow-x-auto">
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
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-xs font-bold text-emerald-700 hover:underline">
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
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn-secondary px-3 py-1.5 text-xs">
                                    Detail
                                </a>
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
