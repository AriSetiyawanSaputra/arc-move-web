@extends('layouts.admin')

@section('title', 'Dashboard — ArcMove Admin')
@section('page_title', 'Dashboard Operasional')

@section('header_actions')
    @if ($appConfig->maintenance_mode)
        <span class="badge-danger">Maintenance Mode Aktif</span>
    @endif
@endsection

@section('content')
    {{-- Metric Cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="card p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Pendapatan Lunas</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                Rp {{ number_format($totalRevenueIdr, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $paidOrdersCount }} transaksi lunas</p>
        </div>

        <div class="card p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Bulan Ini</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-600">
                Rp {{ number_format($monthlyRevenueIdr, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $monthlyPaidOrdersCount }} order lunas bulan ini</p>
        </div>

        <div class="card p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Lisensi Aktif</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $activeLicensesCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Status aktif &amp; belum expired</p>
        </div>

        <div class="card p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Perangkat Terikat</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $boundDevicesCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Lisensi aktif di HP Android</p>
        </div>

        <div class="card p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Versi APK Aktif</p>
            <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-slate-900">
                {{ $latestRelease ? 'v'.$latestRelease->version_name : '—' }}
            </p>
            <p class="mt-1 text-xs text-slate-500">
                {{ $latestRelease ? "versionCode {$latestRelease->version_code} · {$latestRelease->formattedFileSize()}" : 'Belum ada rilis APK' }}
            </p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        {{-- 5 Transaksi Terbaru --}}
        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                <h2 class="text-base font-semibold text-slate-900">5 Transaksi Terbaru</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Lihat Semua &rarr;</a>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <th class="pb-3 pr-4">Order</th>
                            <th class="pb-3 pr-4">Pembeli</th>
                            <th class="pb-3 pr-4">Nominal</th>
                            <th class="pb-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentOrders as $order)
                            @php
                                $badgeClass = match ($order->status) {
                                    \App\Models\Order::STATUS_PAID => 'badge-success',
                                    \App\Models\Order::STATUS_PENDING => 'badge-pending',
                                    \App\Models\Order::STATUS_EXPIRED => 'badge-expired',
                                    default => 'badge-danger',
                                };
                            @endphp
                            <tr>
                                <td class="py-3 pr-4">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-xs font-semibold text-emerald-700 hover:underline">
                                        {{ $order->order_code }}
                                    </a>
                                    <p class="text-xs text-slate-500">{{ $order->package?->name }}</p>
                                </td>
                                <td class="py-3 pr-4">
                                    <p class="text-xs font-medium text-slate-900">{{ $order->buyer_email }}</p>
                                    <p class="text-xs text-slate-500">{{ $order->created_at?->timezone('Asia/Jakarta')->format('d M, H:i') }}</p>
                                </td>
                                <td class="py-3 pr-4 font-medium text-slate-900 whitespace-nowrap">
                                    Rp {{ number_format($order->amount_idr, 0, ',', '.') }}
                                </td>
                                <td class="py-3">
                                    <span class="{{ $badgeClass }}">{{ ucfirst($order->status) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-xs text-slate-500">Belum ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 5 Aktivasi Perangkat Terbaru --}}
        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                <h2 class="text-base font-semibold text-slate-900">5 Aktivasi Perangkat Terbaru</h2>
                <a href="{{ route('admin.licenses.index') }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Kelola Lisensi &rarr;</a>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <th class="pb-3 pr-4">License Key</th>
                            <th class="pb-3 pr-4">Perangkat</th>
                            <th class="pb-3">Aktivasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentActivations as $license)
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="font-mono text-xs font-semibold text-slate-900">{{ $license->license_key }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $license->is_lifetime ? 'Lifetime' : ($license->expires_at ? 'Exp: '.$license->expires_at->timezone('Asia/Jakarta')->format('d M Y') : "{$license->duration_days} hari") }}
                                    </p>
                                </td>
                                <td class="py-3 pr-4">
                                    <p class="text-xs font-medium text-slate-900">{{ $license->device_model ?? 'Belum terikat' }}</p>
                                    @if ($license->device_hash)
                                        <p class="font-mono text-xs text-slate-500">
                                            {{ substr($license->device_hash, 0, 8) }}...{{ substr($license->device_hash, -6) }}
                                        </p>
                                    @endif
                                </td>
                                <td class="py-3 text-xs text-slate-600 whitespace-nowrap">
                                    {{ $license->activated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-xs text-slate-500">Belum ada aktivasi perangkat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
