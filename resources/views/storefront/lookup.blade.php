@extends('layouts.public')

@section('title', 'Cek Pesanan & Unduh Aplikasi — ArcMove')
@section('meta_description', 'Cek status pesanan ArcMove Anda, lihat kembali License Key, serta unduh aplikasi Android (.apk), Windows (.exe), dan Panduan Penggunaan PDF terbaru.')

@section('content')
    <div class="hero-enter mx-auto max-w-xl px-4 py-8 sm:px-6 sm:py-12">
        <div class="card">
            <span class="text-xs font-semibold uppercase tracking-wider text-blue-700">Akses Pesanan Kapan Saja</span>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Cek Pesanan &amp; Unduh Aplikasi</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Masukkan Nomor Pesanan atau License Key beserta Email saat checkout untuk melihat kembali lisensi dan mengunduh pembaruan aplikasi Android (.apk), Windows (.exe), serta Panduan Penggunaan PDF terbaru.
            </p>

            <form method="POST" action="{{ route('order.lookup.search') }}" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="order_code" class="block text-sm font-medium text-slate-700">
                        Nomor Pesanan atau License Key <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="order_code"
                        name="order_code"
                        type="text"
                        required
                        value="{{ old('order_code') }}"
                        placeholder="ARCM-20261214-XXXXXX atau ARCM-XXXX-XXXX-XXXX"
                        class="input-field mt-1.5 font-mono uppercase"
                    >
                    @error('order_code')
                        <p class="input-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="buyer_email" class="block text-sm font-medium text-slate-700">
                        Email Pembeli <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="buyer_email"
                        name="buyer_email"
                        type="email"
                        required
                        value="{{ old('buyer_email') }}"
                        placeholder="nama@email.com"
                        class="input-field mt-1.5"
                    >
                    @error('buyer_email')
                        <p class="input-error">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full py-3">
                    Cari Pesanan Saya
                </button>
            </form>
        </div>
    </div>
@endsection
