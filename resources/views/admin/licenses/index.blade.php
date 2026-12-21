@extends('layouts.admin')

@section('title', 'Manajemen Lisensi — ArcMove Admin')
@section('page_title', 'Manajemen Lisensi')

@section('content')
    <div class="space-y-5 sm:space-y-6">
        {{-- Create Manual License Form --}}
        <div class="card" x-data="{ preset: '{{ old('preset', '30') }}' }">
            <h2 class="text-base font-semibold text-slate-900">Buat Lisensi Manual</h2>
            <p class="mt-1 text-xs text-slate-500">Buat License Key baru secara langsung (misalnya untuk pembayaran manual, kompensasi, atau pengujian).</p>

            <form method="POST" action="{{ route('admin.licenses.store') }}" class="mt-4 grid gap-3.5 sm:grid-cols-12 sm:items-end sm:gap-4">
                @csrf

                <div class="sm:col-span-3">
                    <label for="preset" class="block text-xs font-medium uppercase tracking-wider text-slate-500">Durasi Paket</label>
                    <select id="preset" name="preset" x-model="preset" class="input-field mt-1.5">
                        <option value="30">30 Hari</option>
                        <option value="90">90 Hari</option>
                        <option value="lifetime">Lifetime (Seumur Hidup)</option>
                        <option value="custom">Durasi Kustom (Hari)</option>
                    </select>
                </div>

                <div class="sm:col-span-2" x-show="preset === 'custom'" x-cloak>
                    <label for="custom_days" class="block text-xs font-medium uppercase tracking-wider text-slate-500">Jumlah Hari</label>
                    <input id="custom_days" name="custom_days" type="number" min="1" max="3650" value="{{ old('custom_days', 60) }}" class="input-field mt-1.5">
                </div>

                <div :class="preset === 'custom' ? 'sm:col-span-5' : 'sm:col-span-7'">
                    <label for="notes" class="block text-xs font-medium uppercase tracking-wider text-slate-500">Catatan Admin (Opsional)</label>
                    <input id="notes" name="notes" type="text" value="{{ old('notes') }}" placeholder="Mis. Pembelian manual WA / Pengujian internal" class="input-field mt-1.5">
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="btn-primary w-full py-2.5">Buat Key</button>
                </div>
            </form>
        </div>

        {{-- Search & Filter --}}
        <div class="card">
            <form method="GET" action="{{ route('admin.licenses.index') }}" class="grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <input
                        type="text"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Cari License Key, model Android/Windows, atau catatan..."
                        class="input-field"
                    >
                </div>
                <div class="grid grid-cols-2 gap-3 sm:col-span-5 sm:grid-cols-2">
                    <select name="status" class="input-field">
                        <option value="">Semua Status</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                        <option value="expired" @selected($filters['status'] === 'expired')>Kedaluwarsa</option>
                        <option value="revoked" @selected($filters['status'] === 'revoked')>Dicabut (Revoked)</option>
                    </select>
                    <select name="device" class="input-field">
                        <option value="">Semua Perangkat</option>
                        <option value="bound" @selected($filters['device'] === 'bound')>Terikat Perangkat</option>
                        <option value="unbound" @selected($filters['device'] === 'unbound')>Belum Terikat</option>
                    </select>
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <button type="submit" class="btn-secondary flex-1">Filter</button>
                    @if ($filters['search'] || $filters['status'] || $filters['device'])
                        <a href="{{ route('admin.licenses.index') }}" class="btn-secondary px-3">Reset</a>
                    @endif
                </div>
            </form>

            {{-- Mobile Card View --}}
            <div class="mt-5 space-y-3 md:hidden">
                @forelse ($licenses as $license)
                    @php
                        $statusBadge = match (true) {
                            $license->isRevoked() => 'badge-danger',
                            $license->isExpired() => 'badge-expired',
                            default => 'badge-success',
                        };
                        $statusText = match (true) {
                            $license->isRevoked() => 'Revoked',
                            $license->isExpired() => 'Expired',
                            default => 'Active',
                        };
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                        <div class="flex items-start justify-between gap-2" x-data="copyText(@js($license->license_key))">
                            <div class="min-w-0">
                                <span class="break-all font-mono text-xs font-bold text-slate-900">{{ $license->license_key }}</span>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span class="{{ $statusBadge }}">{{ $statusText }}</span>
                                    @if ($license->is_lifetime)
                                        <span class="badge-info">Lifetime</span>
                                    @else
                                        <span class="badge-expired">{{ $license->duration_days }} Hari</span>
                                    @endif
                                </div>
                            </div>
                            <button type="button" @click="copy()" class="shrink-0 rounded-lg bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-300" x-text="copied ? 'Tersalin!' : 'Salin'">
                                Salin
                            </button>
                        </div>

                        <div class="mt-3 space-y-1 border-t border-slate-200/80 pt-2.5 text-xs text-slate-600">
                            <p>
                                <span class="text-slate-400">Masa aktif:</span>
                                @if ($license->is_lifetime)
                                    Berlaku seumur hidup
                                @elseif ($license->expires_at)
                                    {{ $license->expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                @else
                                    Belum diaktifkan di HP
                                @endif
                            </p>
                            <p>
                                <span class="text-slate-400">Android:</span>
                                @if ($license->isBoundToAndroid())
                                    <strong class="text-slate-800">{{ $license->device_model ?? 'Android Device' }}</strong>
                                    <span class="font-mono text-[11px] text-slate-500">({{ substr($license->device_hash, 0, 8) }}...)</span>
                                @else
                                    <span class="text-amber-700">Belum terikat</span>
                                @endif
                            </p>
                            <p>
                                <span class="text-slate-400">Windows:</span>
                                @if ($license->isBoundToWindows())
                                    <strong class="text-slate-800">{{ $license->windows_device_model ?? 'Windows PC' }}</strong>
                                    <span class="font-mono text-[11px] text-slate-500">({{ substr($license->windows_device_hash, 0, 8) }}...)</span>
                                @else
                                    <span class="text-slate-400">Belum terikat</span>
                                @endif
                            </p>
                            @if ($license->notes)
                                <p class="text-slate-500">{{ $license->notes }}</p>
                            @endif
                            @if ($license->order)
                                <p>
                                    <a href="{{ route('admin.orders.show', $license->order) }}" class="font-mono font-semibold text-blue-700 hover:underline">
                                        Order: {{ $license->order->order_code }}
                                    </a>
                                </p>
                            @endif
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                            @if ($license->isBoundToAndroid())
                                <form method="POST" action="{{ route('admin.licenses.reset-device', $license) }}" onsubmit="return confirm('Reset slot Android untuk {{ $license->license_key }}? Slot Windows tetap aktif.')">
                                    @csrf
                                    <input type="hidden" name="platform" value="android">
                                    <button type="submit" class="btn-secondary px-3 py-1.5 text-xs">Reset Android</button>
                                </form>
                            @endif

                            @if ($license->isBoundToWindows())
                                <form method="POST" action="{{ route('admin.licenses.reset-device', $license) }}" onsubmit="return confirm('Reset slot Windows untuk {{ $license->license_key }}? Slot Android tetap aktif.')">
                                    @csrf
                                    <input type="hidden" name="platform" value="windows">
                                    <button type="submit" class="btn-secondary px-3 py-1.5 text-xs">Reset Windows</button>
                                </form>
                            @endif

                            @if ($license->isBoundToAndroid() && $license->isBoundToWindows())
                                <form method="POST" action="{{ route('admin.licenses.reset-device', $license) }}" onsubmit="return confirm('Reset SEMUA perangkat (Android & Windows) untuk {{ $license->license_key }}?')">
                                    @csrf
                                    <input type="hidden" name="platform" value="all">
                                    <button type="submit" class="btn-secondary px-3 py-1.5 text-xs">Reset Semua</button>
                                </form>
                            @endif

                            @if (! $license->is_lifetime)
                                <form method="POST" action="{{ route('admin.licenses.extend', $license) }}" class="inline-flex items-center gap-1">
                                    @csrf
                                    <input type="hidden" name="mode" value="days">
                                    <input type="number" name="extend_days" value="30" min="1" max="3650" class="w-16 rounded-lg border-slate-300 px-2 py-1.5 text-xs" aria-label="Tambah hari">
                                    <button type="submit" class="btn-secondary px-2.5 py-1.5 text-xs">+Hari</button>
                                </form>

                                <form method="POST" action="{{ route('admin.licenses.extend', $license) }}" onsubmit="return confirm('Ubah lisensi {{ $license->license_key }} menjadi Lifetime?')">
                                    @csrf
                                    <input type="hidden" name="mode" value="lifetime">
                                    <button type="submit" class="btn-secondary px-2.5 py-1.5 text-xs text-sky-700">Lifetime</button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('admin.licenses.toggle-status', $license) }}" onsubmit="return confirm('{{ $license->isRevoked() ? 'Aktifkan kembali lisensi '.$license->license_key.'?' : 'Cabut (revoke) lisensi '.$license->license_key.'? Akses perangkat akan langsung diblokir.' }}')">
                                @csrf
                                <button type="submit" class="{{ $license->isRevoked() ? 'btn-primary px-3 py-1.5 text-xs' : 'btn-danger px-3 py-1.5 text-xs' }}">
                                    {{ $license->isRevoked() ? 'Aktifkan' : 'Revoke' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">Belum ada data lisensi yang cocok.</p>
                @endforelse
            </div>

            {{-- Desktop Licenses Table --}}
            <div class="mt-6 hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <th class="pb-3 pr-4">License Key &amp; Catatan</th>
                            <th class="pb-3 pr-4">Status &amp; Masa Aktif</th>
                            <th class="pb-3 pr-4">Perangkat Terikat</th>
                            <th class="pb-3 text-right">Aksi Operasional</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($licenses as $license)
                            @php
                                $statusBadge = match (true) {
                                    $license->isRevoked() => 'badge-danger',
                                    $license->isExpired() => 'badge-expired',
                                    default => 'badge-success',
                                };
                                $statusText = match (true) {
                                    $license->isRevoked() => 'Revoked',
                                    $license->isExpired() => 'Expired',
                                    default => 'Active',
                                };
                            @endphp
                            <tr class="align-top">
                                <td class="py-4 pr-4">
                                    <div class="flex items-center gap-2" x-data="copyText(@js($license->license_key))">
                                        <span class="font-mono text-xs font-bold text-slate-900">{{ $license->license_key }}</span>
                                        <button type="button" @click="copy()" class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700 hover:bg-slate-200" x-text="copied ? 'Tersalin!' : 'Salin'">
                                            Salin
                                        </button>
                                    </div>
                                    @if ($license->notes)
                                        <p class="mt-1 max-w-xs text-xs text-slate-500">{{ $license->notes }}</p>
                                    @endif
                                    @if ($license->order)
                                        <a href="{{ route('admin.orders.show', $license->order) }}" class="mt-1 inline-block font-mono text-xs text-blue-700 hover:underline">
                                            Order: {{ $license->order->order_code }}
                                        </a>
                                    @endif
                                </td>

                                <td class="py-4 pr-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="{{ $statusBadge }}">{{ $statusText }}</span>
                                        @if ($license->is_lifetime)
                                            <span class="badge-info">Lifetime</span>
                                        @else
                                            <span class="badge-expired">{{ $license->duration_days }} Hari</span>
                                        @endif
                                    </div>
                                    <p class="mt-1.5 text-xs text-slate-600">
                                        @if ($license->is_lifetime)
                                            Berlaku seumur hidup
                                        @elseif ($license->expires_at)
                                            Berakhir: {{ $license->expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                        @else
                                            Belum diaktifkan di HP
                                        @endif
                                    </p>
                                </td>

                                <td class="py-4 pr-4">
                                    <div class="space-y-2.5">
                                        <div>
                                            <div class="flex items-center gap-1.5">
                                                <span class="badge-info">Android</span>
                                                @if (! $license->isBoundToAndroid())
                                                    <span class="text-xs text-slate-400">Kosong</span>
                                                @endif
                                            </div>
                                            @if ($license->isBoundToAndroid())
                                                <p class="mt-1 text-xs font-semibold text-slate-900">{{ $license->device_model ?? 'Android Device' }}</p>
                                                <p class="font-mono text-[11px] text-slate-500">
                                                    {{ substr($license->device_hash, 0, 8) }}...{{ substr($license->device_hash, -6) }}
                                                </p>
                                                <p class="text-[11px] text-slate-400">
                                                    Verif: {{ $license->last_verified_at?->timezone('Asia/Jakarta')->format('d M, H:i') ?? '—' }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="border-t border-slate-100 pt-2">
                                            <div class="flex items-center gap-1.5">
                                                <span class="badge-brand">Windows</span>
                                                @if (! $license->isBoundToWindows())
                                                    <span class="text-xs text-slate-400">Kosong</span>
                                                @endif
                                            </div>
                                            @if ($license->isBoundToWindows())
                                                <p class="mt-1 text-xs font-semibold text-slate-900">{{ $license->windows_device_model ?? 'Windows PC' }}</p>
                                                <p class="font-mono text-[11px] text-slate-500">
                                                    {{ substr($license->windows_device_hash, 0, 8) }}...{{ substr($license->windows_device_hash, -6) }}
                                                </p>
                                                <p class="text-[11px] text-slate-400">
                                                    Verif: {{ $license->windows_last_verified_at?->timezone('Asia/Jakarta')->format('d M, H:i') ?? '—' }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($license->isBoundToAndroid())
                                            <form method="POST" action="{{ route('admin.licenses.reset-device', $license) }}" onsubmit="return confirm('Reset slot Android untuk {{ $license->license_key }}? Slot Windows tidak akan terganggu.')">
                                                @csrf
                                                <input type="hidden" name="platform" value="android">
                                                <button type="submit" class="btn-secondary px-3 py-1.5 text-xs">
                                                    Reset Android
                                                </button>
                                            </form>
                                        @endif

                                        @if ($license->isBoundToWindows())
                                            <form method="POST" action="{{ route('admin.licenses.reset-device', $license) }}" onsubmit="return confirm('Reset slot Windows untuk {{ $license->license_key }}? Slot Android tidak akan terganggu.')">
                                                @csrf
                                                <input type="hidden" name="platform" value="windows">
                                                <button type="submit" class="btn-secondary px-3 py-1.5 text-xs">
                                                    Reset Windows
                                                </button>
                                            </form>
                                        @endif

                                        @if ($license->isBoundToAndroid() && $license->isBoundToWindows())
                                            <form method="POST" action="{{ route('admin.licenses.reset-device', $license) }}" onsubmit="return confirm('Reset SEMUA perangkat (Android & Windows) untuk {{ $license->license_key }}?')">
                                                @csrf
                                                <input type="hidden" name="platform" value="all">
                                                <button type="submit" class="btn-secondary px-3 py-1.5 text-xs">
                                                    Reset Semua
                                                </button>
                                            </form>
                                        @endif

                                        @if (! $license->is_lifetime)
                                            <form method="POST" action="{{ route('admin.licenses.extend', $license) }}" class="inline-flex items-center gap-1">
                                                @csrf
                                                <input type="hidden" name="mode" value="days">
                                                <input type="number" name="extend_days" value="30" min="1" max="3650" class="w-16 rounded-lg border-slate-300 px-2 py-1 text-xs" aria-label="Tambah hari">
                                                <button type="submit" class="btn-secondary px-2.5 py-1.5 text-xs">+Hari</button>
                                            </form>

                                            <form method="POST" action="{{ route('admin.licenses.extend', $license) }}" onsubmit="return confirm('Ubah lisensi {{ $license->license_key }} menjadi Lifetime?')">
                                                @csrf
                                                <input type="hidden" name="mode" value="lifetime">
                                                <button type="submit" class="btn-secondary px-2.5 py-1.5 text-xs text-sky-700">Set Lifetime</button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('admin.licenses.toggle-status', $license) }}" onsubmit="return confirm('{{ $license->isRevoked() ? 'Aktifkan kembali lisensi '.$license->license_key.'?' : 'Cabut (revoke) lisensi '.$license->license_key.'? Akses perangkat akan langsung diblokir.' }}')">
                                            @csrf
                                            <button type="submit" class="{{ $license->isRevoked() ? 'btn-primary px-3 py-1.5 text-xs' : 'btn-danger px-3 py-1.5 text-xs' }}">
                                                {{ $license->isRevoked() ? 'Aktifkan' : 'Revoke' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-sm text-slate-500">Belum ada data lisensi yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                {{ $licenses->links() }}
            </div>
        </div>
    </div>
@endsection
