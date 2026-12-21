@extends('layouts.admin')

@section('title', 'Manajemen Rilis Aplikasi — ArcMove Admin')
@section('page_title', 'Manajemen Rilis Aplikasi')

@section('header_actions')
    <a href="{{ route('admin.settings.index') }}" class="btn-secondary px-3 py-2 text-xs">Pengaturan Aplikasi &rarr;</a>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- Upload New Release Form (Android / Windows) --}}
        <div
            class="card"
            x-data="{
                platform: @js(old('platform', 'android')),
                nextCodes: @js($nextVersionCodes),
            }"
        >
            <h2 class="text-base font-semibold text-slate-900">Unggah Rilis Aplikasi Baru</h2>
            <p class="mt-1 text-xs text-slate-500">
                Mendukung rilis <strong>Android (.apk)</strong> di direktori privat <span class="font-mono">storage/app/releases/</span> serta rilis <strong>Windows (.exe / .msi)</strong> via tautan eksternal (Cloudflare R2) atau unggah file lokal.
            </p>

            <form method="POST" action="{{ route('admin.releases.store') }}" enctype="multipart/form-data" class="mt-5 space-y-5">
                @csrf

                <div class="grid gap-5 sm:grid-cols-3">
                    <div>
                        <label for="platform" class="block text-sm font-medium text-slate-700">Platform <span class="text-rose-600">*</span></label>
                        <select id="platform" name="platform" x-model="platform" class="input-field mt-1.5">
                            <option value="android">Android (.apk)</option>
                            <option value="windows">Windows (.exe / .msi / URL R2)</option>
                        </select>
                        @error('platform') <p class="input-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="version_code" class="block text-sm font-medium text-slate-700">Version Code <span class="text-rose-600">*</span></label>
                        <input id="version_code" name="version_code" type="number" min="1" required value="{{ old('version_code', $nextVersionCodes['android']) }}" class="input-field mt-1.5 font-mono">
                        @error('version_code') <p class="input-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="version_name" class="block text-sm font-medium text-slate-700">Version Name <span class="text-rose-600">*</span></label>
                        <input id="version_name" name="version_name" type="text" required value="{{ old('version_name') }}" :placeholder="platform === 'windows' ? '1.0.0' : '2.0.1'" class="input-field mt-1.5 font-mono">
                        @error('version_name') <p class="input-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2" x-show="platform === 'windows'" x-cloak>
                    <div>
                        <label for="external_download_url" class="block text-sm font-medium text-slate-700">
                            URL Unduhan Eksternal HTTPS (Cloudflare R2 / CDN)
                        </label>
                        <input
                            id="external_download_url"
                            name="external_download_url"
                            type="url"
                            value="{{ old('external_download_url') }}"
                            placeholder="https://cdn.arcmove.web.id/windows/ArcMove-Setup-1.0.0.exe"
                            class="input-field mt-1.5 font-mono text-xs"
                        >
                        <p class="mt-1 text-xs text-slate-500">Isi tautan HTTPS langsung ke installer <span class="font-mono">.exe</span> jika di-host di R2/CDN, atau kosongkan untuk mengunggah file lokal di bawah.</p>
                        @error('external_download_url') <p class="input-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sha256_checksum" class="block text-sm font-medium text-slate-700">
                            SHA-256 Checksum (Opsional untuk URL Eksternal)
                        </label>
                        <input
                            id="sha256_checksum"
                            name="sha256_checksum"
                            type="text"
                            value="{{ old('sha256_checksum') }}"
                            placeholder="64 karakter hex sha256 (opsional)"
                            class="input-field mt-1.5 font-mono text-xs"
                        >
                        @error('sha256_checksum') <p class="input-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="apk_file" class="block text-sm font-medium text-slate-700">
                        <span x-text="platform === 'windows' ? 'File Installer Windows (.exe / .msi) — Opsional jika URL Eksternal diisi' : 'File APK (.apk)'">File APK (.apk)</span>
                        <span x-show="platform === 'android'" class="text-rose-600">*</span>
                    </label>
                    <input
                        id="apk_file"
                        name="apk_file"
                        type="file"
                        :accept="platform === 'windows' ? '.exe,.msi,application/octet-stream' : '.apk,application/vnd.android.package-archive'"
                        :required="platform === 'android'"
                        class="mt-1.5 block w-full text-sm text-slate-700 file:mr-3 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800"
                    >
                    @error('apk_file') <p class="input-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="release_notes" class="block text-sm font-medium text-slate-700">Catatan Rilis (Opsional)</label>
                    <textarea id="release_notes" name="release_notes" rows="3" placeholder="Ringkasan pembaruan versi ini..." class="input-field mt-1.5">{{ old('release_notes') }}</textarea>
                    @error('release_notes') <p class="input-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                    <label class="inline-flex items-start gap-2.5 text-sm font-medium text-slate-700 sm:items-center">
                        <input type="hidden" name="set_as_latest" value="0">
                        <input type="checkbox" name="set_as_latest" value="1" @checked(old('set_as_latest', true)) class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600 focus:ring-blue-500 sm:mt-0">
                        <span>Tetapkan langsung sebagai rilis terbaru pada platform ini (<span class="font-mono text-xs">is_latest</span>)</span>
                    </label>

                    <button type="submit" class="btn-primary w-full sm:w-auto">Simpan Rilis</button>
                </div>
            </form>
        </div>

        {{-- Upload Usage Guide PDF Form --}}
        <div class="card">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Panduan Penggunaan Aplikasi (PDF)</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        File <span class="font-mono">.pdf</span> disimpan aman di direktori privat <span class="font-mono">storage/app/releases/</span> dan otomatis tampil bersama tombol unduh APK di halaman pesanan lunas.
                    </p>
                </div>
                @if ($guidePdf)
                    <span class="badge-success">Tersedia &bull; {{ $guidePdf['formatted_size'] }}</span>
                @else
                    <span class="badge-pending">Belum Diunggah</span>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.releases.guide.store') }}" enctype="multipart/form-data" class="mt-5 flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
                @csrf
                <div class="min-w-0 w-full sm:flex-1">
                    <label for="guide_pdf" class="block text-sm font-medium text-slate-700">
                        {{ $guidePdf ? 'Ganti File Panduan PDF (.pdf)' : 'Pilih File Panduan PDF (.pdf)' }} <span class="text-rose-600">*</span>
                    </label>
                    <input id="guide_pdf" name="guide_pdf" type="file" accept=".pdf,application/pdf" required class="mt-1.5 block w-full text-sm text-slate-700 file:mr-3 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800">
                    @error('guide_pdf') <p class="input-error">{{ $message }}</p> @enderror
                    @if ($guidePdf)
                        <p class="mt-1.5 text-xs text-slate-500">
                            Terakhir diperbarui: {{ $guidePdf['updated_at']->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                        </p>
                    @endif
                </div>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <button type="submit" class="btn-primary w-full sm:w-auto">
                        {{ $guidePdf ? 'Perbarui Panduan PDF' : 'Unggah Panduan PDF' }}
                    </button>
                </div>
            </form>

            @if ($guidePdf)
                <div class="mt-4 border-t border-slate-100 pt-3">
                    <form method="POST" action="{{ route('admin.releases.guide.destroy') }}" onsubmit="return confirm('Hapus file PDF panduan penggunaan? Tombol unduh panduan di halaman pesanan akan disembunyikan sementara.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger px-3 py-1.5 text-xs">Hapus Panduan PDF</button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Release History Table --}}
        <div class="card">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-900">Riwayat Rilis Aplikasi</h2>
                <div class="flex items-center gap-2 text-xs">
                    <a href="{{ route('admin.releases.index') }}" class="{{ $platformFilter === '' ? 'btn-primary px-3 py-1.5 text-xs' : 'btn-secondary px-3 py-1.5 text-xs' }}">Semua</a>
                    <a href="{{ route('admin.releases.index', ['platform' => 'android']) }}" class="{{ $platformFilter === 'android' ? 'btn-primary px-3 py-1.5 text-xs' : 'btn-secondary px-3 py-1.5 text-xs' }}">Android</a>
                    <a href="{{ route('admin.releases.index', ['platform' => 'windows']) }}" class="{{ $platformFilter === 'windows' ? 'btn-primary px-3 py-1.5 text-xs' : 'btn-secondary px-3 py-1.5 text-xs' }}">Windows</a>
                </div>
            </div>

            {{-- Mobile Release Cards --}}
            <div class="mt-4 space-y-3 md:hidden">
                @forelse ($releases as $release)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-mono text-sm font-bold text-slate-900">v{{ $release->version_name }}</span>
                                    <span class="{{ $release->platform === \App\Models\AppRelease::PLATFORM_WINDOWS ? 'badge-brand' : 'badge-info' }}">
                                        {{ $release->platform === \App\Models\AppRelease::PLATFORM_WINDOWS ? 'Windows' : 'Android' }}
                                    </span>
                                    @if ($release->is_latest)
                                        <span class="badge-success">Terbaru</span>
                                    @endif
                                </div>
                                <p class="mt-0.5 font-mono text-xs text-slate-500">
                                    code: {{ $release->version_code }}
                                    @if ($release->hasExternalDownloadUrl())
                                        &bull; URL Eksternal
                                    @else
                                        &bull; {{ $release->formattedFileSize() }}
                                    @endif
                                </p>
                            </div>
                            <span class="text-[11px] text-slate-400">{{ $release->created_at?->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                        </div>

                        @if ($release->hasExternalDownloadUrl())
                            <p class="mt-2 truncate font-mono text-[11px] text-blue-700" title="{{ $release->external_download_url }}">
                                {{ $release->external_download_url }}
                            </p>
                        @endif

                        @if ($release->sha256_checksum)
                            <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-slate-200/80 pt-2.5" x-data="copyText(@js($release->sha256_checksum))">
                                <span class="truncate font-mono text-[11px] text-slate-500">
                                    SHA256: {{ substr($release->sha256_checksum, 0, 12) }}...{{ substr($release->sha256_checksum, -8) }}
                                </span>
                                <button type="button" @click="copy()" class="shrink-0 text-xs font-semibold text-blue-700 hover:underline" x-text="copied ? 'Tersalin!' : 'Salin'">Salin</button>
                            </div>
                        @endif

                        @if ($release->release_notes)
                            <p class="mt-2 text-xs leading-relaxed text-slate-600">{{ $release->release_notes }}</p>
                        @endif

                        <div class="mt-3 flex flex-wrap gap-2 border-t border-slate-200/80 pt-3">
                            @if (! $release->is_latest)
                                <form method="POST" action="{{ route('admin.releases.set-latest', $release) }}" class="flex-1">
                                    @csrf
                                    <button type="submit" class="btn-secondary w-full px-3 py-1.5 text-xs">Set Terbaru</button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('admin.releases.destroy', $release) }}" onsubmit="return confirm('Hapus rilis v{{ $release->version_name }} secara permanen?')" class="{{ $release->is_latest ? 'w-full' : 'flex-1' }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger w-full px-3 py-1.5 text-xs">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">Belum ada file rilis yang diunggah.</p>
                @endforelse
            </div>

            {{-- Desktop Table --}}
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <th class="pb-3 pr-4">Versi &amp; Platform</th>
                            <th class="pb-3 pr-4">Sumber &amp; SHA-256</th>
                            <th class="pb-3 pr-4">Catatan Rilis</th>
                            <th class="pb-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($releases as $release)
                            <tr class="align-top">
                                <td class="py-4 pr-4 whitespace-nowrap">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-mono text-sm font-bold text-slate-900">v{{ $release->version_name }}</span>
                                        <span class="{{ $release->platform === \App\Models\AppRelease::PLATFORM_WINDOWS ? 'badge-brand' : 'badge-info' }}">
                                            {{ $release->platform === \App\Models\AppRelease::PLATFORM_WINDOWS ? 'Windows' : 'Android' }}
                                        </span>
                                        @if ($release->is_latest)
                                            <span class="badge-success">Terbaru</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 font-mono text-xs text-slate-500">code: {{ $release->version_code }}</p>
                                    <p class="text-xs text-slate-400">{{ $release->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</p>
                                </td>

                                <td class="py-4 pr-4">
                                    @if ($release->hasExternalDownloadUrl())
                                        <p class="text-xs font-semibold text-blue-700">URL Eksternal (R2 / CDN)</p>
                                        <p class="mt-0.5 max-w-xs truncate font-mono text-[11px] text-slate-500" title="{{ $release->external_download_url }}">
                                            {{ $release->external_download_url }}
                                        </p>
                                    @else
                                        <p class="text-xs font-semibold text-slate-800">{{ $release->formattedFileSize() }}</p>
                                    @endif

                                    @if ($release->sha256_checksum)
                                        <div class="mt-1 flex items-center gap-2" x-data="copyText(@js($release->sha256_checksum))">
                                            <span class="font-mono text-xs text-slate-500">
                                                {{ substr($release->sha256_checksum, 0, 12) }}...{{ substr($release->sha256_checksum, -8) }}
                                            </span>
                                            <button type="button" @click="copy()" class="text-xs font-semibold text-blue-700 hover:underline" x-text="copied ? 'Tersalin!' : 'Salin'">Salin</button>
                                        </div>
                                    @endif
                                </td>

                                <td class="py-4 pr-4 max-w-xs text-xs leading-relaxed text-slate-600">
                                    {{ $release->release_notes ?: '—' }}
                                </td>

                                <td class="py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @if (! $release->is_latest)
                                            <form method="POST" action="{{ route('admin.releases.set-latest', $release) }}">
                                                @csrf
                                                <button type="submit" class="btn-secondary px-3 py-1.5 text-xs">Set Terbaru</button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('admin.releases.destroy', $release) }}" onsubmit="return confirm('Hapus rilis v{{ $release->version_name }} secara permanen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger px-3 py-1.5 text-xs">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-sm text-slate-500">Belum ada file rilis yang diunggah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
