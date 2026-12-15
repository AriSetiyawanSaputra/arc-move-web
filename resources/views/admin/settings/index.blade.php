@extends('layouts.admin')

@section('title', 'Pengaturan Aplikasi — ArcMove Admin')
@section('page_title', 'Pengaturan Aplikasi & Kontak Resmi')

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="card">
            <h2 class="text-base font-semibold text-slate-900">Konfigurasi Global (`app_configs`)</h2>
            <p class="mt-1 text-xs text-slate-500">
                Pengaturan ini langsung disinkronkan ke respons JSON API Android (<span class="font-mono">/api/v1/license/*</span>), footer storefront, halaman legal, dan email transaksional.
            </p>

            <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-6 space-y-5">
                @csrf
                @method('PUT')

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="min_app_version_code" class="block text-sm font-medium text-slate-700">Minimum App Version Code <span class="text-rose-600">*</span></label>
                        <input id="min_app_version_code" name="min_app_version_code" type="number" min="1" required value="{{ old('min_app_version_code', $appConfig->min_app_version_code) }}" class="input-field mt-1.5 font-mono">
                        @error('min_app_version_code') <p class="input-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center pt-1 sm:pt-6">
                        <label class="inline-flex items-start gap-3 text-sm font-medium text-slate-700 sm:items-center">
                            <input type="hidden" name="maintenance_mode" value="0">
                            <input type="checkbox" name="maintenance_mode" value="1" @checked(old('maintenance_mode', $appConfig->maintenance_mode)) class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-rose-600 focus:ring-rose-500 sm:mt-0">
                            <span>Aktifkan Maintenance Mode (API mengembalikan HTTP 503)</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="announcement_text" class="block text-sm font-medium text-slate-700">Pesan Pengumuman Aplikasi Android (Opsional)</label>
                    <textarea id="announcement_text" name="announcement_text" rows="3" placeholder="Kosongkan jika tidak ada banner pengumuman." class="input-field mt-1.5">{{ old('announcement_text', $appConfig->announcement_text) }}</textarea>
                    @error('announcement_text') <p class="input-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-5 border-t border-slate-200 pt-5 sm:grid-cols-2">
                    <div>
                        <label for="support_email" class="block text-sm font-medium text-slate-700">Email Dukungan Resmi <span class="text-rose-600">*</span></label>
                        <input id="support_email" name="support_email" type="email" required value="{{ old('support_email', $appConfig->support_email) }}" class="input-field mt-1.5">
                        @error('support_email') <p class="input-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="support_whatsapp" class="block text-sm font-medium text-slate-700">WhatsApp Dukungan Resmi (628...) <span class="text-rose-600">*</span></label>
                        <input id="support_whatsapp" name="support_whatsapp" type="text" required value="{{ old('support_whatsapp', $appConfig->support_whatsapp) }}" class="input-field mt-1.5 font-mono">
                        @error('support_whatsapp') <p class="input-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-200 pt-5">
                    <button type="submit" class="btn-primary w-full sm:w-auto">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
