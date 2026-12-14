@extends('layouts.admin')

@section('title', 'Manajemen Paket Harga — ArcMove Admin')
@section('page_title', 'Manajemen Paket Harga')

@section('header_actions')
    <a href="{{ route('admin.packages.create') }}" class="btn-primary py-2 text-xs">
        + Tambah Paket
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead>
                    <tr class="text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <th class="pb-3 pr-4">Urutan</th>
                        <th class="pb-3 pr-4">Paket &amp; Slug</th>
                        <th class="pb-3 pr-4">Durasi</th>
                        <th class="pb-3 pr-4">Harga IDR</th>
                        <th class="pb-3 pr-4">Status</th>
                        <th class="pb-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($packages as $package)
                        <tr>
                            <td class="py-4 pr-4 font-mono text-xs text-slate-600">#{{ $package->sort_order }}</td>
                            <td class="py-4 pr-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-900">{{ $package->name }}</span>
                                    @if ($package->badge_text)
                                        <span class="{{ $package->is_lifetime ? 'badge-info' : 'badge-success' }}">{{ $package->badge_text }}</span>
                                    @endif
                                </div>
                                <p class="mt-0.5 font-mono text-xs text-slate-500">/checkout/{{ $package->slug }} &bull; {{ $package->orders_count }} order</p>
                            </td>
                            <td class="py-4 pr-4 text-xs text-slate-700">
                                {{ $package->is_lifetime ? 'Lifetime' : "{$package->duration_days} Hari" }}
                            </td>
                            <td class="py-4 pr-4 font-semibold text-slate-900 whitespace-nowrap">
                                {{ $package->formattedPrice() }}
                            </td>
                            <td class="py-4 pr-4">
                                <span class="{{ $package->is_active ? 'badge-success' : 'badge-expired' }}">
                                    {{ $package->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.packages.edit', $package) }}" class="btn-secondary px-3 py-1.5 text-xs">Edit</a>

                                    <form method="POST" action="{{ route('admin.packages.toggle-active', $package) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary px-3 py-1.5 text-xs">
                                            {{ $package->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    @if ($package->orders_count === 0)
                                        <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" onsubmit="return confirm('Hapus paket {{ $package->name }} secara permanen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger px-3 py-1.5 text-xs">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-sm text-slate-500">Belum ada paket harga.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
