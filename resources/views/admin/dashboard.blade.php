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
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-5">
        <div class="card col-span-2 p-4 sm:col-span-1 sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Total Pendapatan Lunas</p>
            <p class="mt-1.5 text-xl font-bold tracking-tight text-slate-900 sm:mt-2 sm:text-2xl">
                Rp {{ number_format($totalRevenueIdr, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $paidOrdersCount }} transaksi lunas</p>
        </div>

        <div class="card col-span-2 p-4 sm:col-span-1 sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Bulan Ini</p>
            <p class="mt-1.5 text-xl font-bold tracking-tight text-blue-600 sm:mt-2 sm:text-2xl">
                Rp {{ number_format($monthlyRevenueIdr, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $monthlyPaidOrdersCount }} order lunas bulan ini</p>
        </div>

        <div class="card p-4 sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Lisensi Aktif</p>
            <p class="mt-1.5 text-xl font-bold tracking-tight text-slate-900 sm:mt-2 sm:text-2xl">{{ $activeLicensesCount }}</p>
            <p class="mt-1 text-[11px] text-slate-500 sm:text-xs">Aktif &amp; belum expired</p>
        </div>

        <div class="card p-4 sm:p-5">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Perangkat Terikat</p>
            <p class="mt-1.5 text-xl font-bold tracking-tight text-slate-900 sm:mt-2 sm:text-2xl">{{ $boundDevicesCount }}</p>
            <p class="mt-1 text-[11px] text-slate-500 sm:text-xs">Aktif di HP Android</p>
        </div>

        <div class="card col-span-2 p-4 sm:col-span-2 sm:p-5 xl:col-span-1">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 sm:text-xs">Versi APK Aktif</p>
            <p class="mt-1.5 font-mono text-xl font-bold tracking-tight text-slate-900 sm:mt-2 sm:text-2xl">
                {{ $latestRelease ? 'v'.$latestRelease->version_name : '—' }}
            </p>
            <p class="mt-1 text-xs text-slate-500">
                {{ $latestRelease ? "versionCode {$latestRelease->version_code} · {$latestRelease->formattedFileSize()}" : 'Belum ada rilis APK' }}
            </p>
        </div>
    </div>

    <div class="mt-5 grid gap-5 sm:mt-6 sm:gap-6 xl:grid-cols-2">
        {{-- 5 Transaksi Terbaru --}}
        <div class="card">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-3.5 sm:pb-4">
                <h2 class="text-sm font-semibold text-slate-900 sm:text-base">5 Transaksi Terbaru</h2>
                <a href="{{ route('admin.orders.index') }}" class="shrink-0 text-xs font-semibold text-blue-700 hover:text-blue-800">Lihat Semua &rarr;</a>
            </div>

            {{-- Mobile Card List --}}
            <div class="mt-3 divide-y divide-slate-100 md:hidden">
                @forelse ($recentOrders as $order)
                    @php
                        $badgeClass = match ($order->status) {
                            \App\Models\Order::STATUS_PAID => 'badge-success',
                            \App\Models\Order::STATUS_PENDING => 'badge-pending',
                            \App\Models\Order::STATUS_EXPIRED => 'badge-expired',
                            default => 'badge-danger',
                        };
                    @endphp
                    <a href="{{ route('admin.orders.show', $order) }}" class="block py-3 transition hover:bg-slate-50">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-mono text-xs font-semibold text-blue-700">{{ $order->order_code }}</span>
                            <span class="{{ $badgeClass }} shrink-0">{{ ucfirst($order->status) }}</span>
                        </div>
                        <p class="mt-1 truncate text-xs font-medium text-slate-900">{{ $order->buyer_email }}</p>
                        <div class="mt-1 flex items-center justify-between gap-2 text-xs text-slate-500">
                            <span>{{ $order->package?->name }}</span>
                            <span class="font-semibold text-slate-900">Rp {{ number_format($order->amount_idr, 0, ',', '.') }}</span>
                        </div>
                    </a>
                @empty
                    <p class="py-6 text-center text-xs text-slate-500">Belum ada transaksi.</p>
                @endforelse
            </div>

            {{-- Desktop Table --}}
            <div class="mt-4 hidden overflow-x-auto md:block">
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
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-xs font-semibold text-blue-700 hover:underline">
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
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-3.5 sm:pb-4">
                <h2 class="text-sm font-semibold text-slate-900 sm:text-base">5 Aktivasi Perangkat Terbaru</h2>
                <a href="{{ route('admin.licenses.index') }}" class="shrink-0 text-xs font-semibold text-blue-700 hover:text-blue-800">Kelola Lisensi &rarr;</a>
            </div>

            {{-- Mobile Card List --}}
            <div class="mt-3 divide-y divide-slate-100 md:hidden">
                @forelse ($recentActivations as $license)
                    <div class="py-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-mono text-xs font-semibold text-slate-900">{{ $license->license_key }}</p>
                            <span class="text-[11px] text-slate-500">{{ $license->activated_at?->timezone('Asia/Jakarta')->format('d M, H:i') }}</span>
                        </div>
                        <p class="mt-1 text-xs font-medium text-slate-700">{{ $license->device_model ?? 'Belum terikat' }}</p>
                        <div class="mt-0.5 flex items-center justify-between gap-2 text-[11px] text-slate-500">
                            <span>{{ $license->is_lifetime ? 'Lifetime' : ($license->expires_at ? 'Exp: '.$license->expires_at->timezone('Asia/Jakarta')->format('d M Y') : "{$license->duration_days} hari") }}</span>
                            @if ($license->device_hash)
                                <span class="font-mono">{{ substr($license->device_hash, 0, 8) }}...{{ substr($license->device_hash, -6) }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-500">Belum ada aktivasi perangkat.</p>
                @endforelse
            </div>

            {{-- Desktop Table --}}
            <div class="mt-4 hidden overflow-x-auto md:block">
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
