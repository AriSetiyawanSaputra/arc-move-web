@php
    $featuresText = old('features_text', implode("\n", $package->features_json ?? []));
    $isLifetimeInitial = old('is_lifetime', $package->is_lifetime) ? 'true' : 'false';
@endphp

<div class="space-y-5" x-data="{ isLifetime: {{ $isLifetimeInitial }} }">
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nama Paket <span class="text-rose-600">*</span></label>
            <input id="name" name="name" type="text" required value="{{ old('name', $package->name) }}" placeholder="Mis. Akses 30 Hari" class="input-field mt-1.5">
            @error('name') <p class="input-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="slug" class="block text-sm font-medium text-slate-700">Slug URL <span class="text-rose-600">*</span></label>
            <input id="slug" name="slug" type="text" required value="{{ old('slug', $package->slug) }}" placeholder="akses-30-hari" class="input-field mt-1.5 font-mono">
            @error('slug') <p class="input-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <label for="price_idr" class="block text-sm font-medium text-slate-700">Harga (IDR) <span class="text-rose-600">*</span></label>
            <input id="price_idr" name="price_idr" type="number" min="1000" required value="{{ old('price_idr', $package->price_idr) }}" placeholder="49000" class="input-field mt-1.5">
            @error('price_idr') <p class="input-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="duration_days" class="block text-sm font-medium text-slate-700">Durasi (Hari)</label>
            <input id="duration_days" name="duration_days" type="number" min="1" max="3650" :disabled="isLifetime" value="{{ old('duration_days', $package->duration_days) }}" placeholder="30" class="input-field mt-1.5 disabled:bg-slate-100 disabled:text-slate-400">
            @error('duration_days') <p class="input-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="sort_order" class="block text-sm font-medium text-slate-700">Urutan Tampil <span class="text-rose-600">*</span></label>
            <input id="sort_order" name="sort_order" type="number" min="0" required value="{{ old('sort_order', $package->sort_order ?? 1) }}" class="input-field mt-1.5">
            @error('sort_order') <p class="input-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="badge_text" class="block text-sm font-medium text-slate-700">Label Badge (Opsional)</label>
            <input id="badge_text" name="badge_text" type="text" value="{{ old('badge_text', $package->badge_text) }}" placeholder="Mis. Paling Populer / Sekali Bayar" class="input-field mt-1.5">
            @error('badge_text') <p class="input-error">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-wrap items-center gap-4 pt-1 sm:gap-6 sm:pt-6">
            <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-700">
                <input type="hidden" name="is_lifetime" value="0">
                <input type="checkbox" name="is_lifetime" value="1" x-model="isLifetime" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Paket Lifetime (Seumur Hidup)</span>
            </label>

            <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-700">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Tampil di Storefront</span>
            </label>
        </div>
    </div>

    <div>
        <label for="features_text" class="block text-sm font-medium text-slate-700">Daftar Fitur (1 baris per poin) <span class="text-rose-600">*</span></label>
        <textarea id="features_text" name="features_text" rows="5" required placeholder="Akses penuh analisis papan catur berbasis engine Stockfish lokal ARM64" class="input-field mt-1.5">{{ $featuresText }}</textarea>
        @error('features_json') <p class="input-error">{{ $message }}</p> @enderror
    </div>
</div>
