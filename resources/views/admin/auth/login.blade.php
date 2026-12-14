<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk Panel Admin — ArcMove</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-900 antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            <a href="{{ route('storefront.home') }}" class="inline-flex items-center gap-2.5 text-2xl font-bold tracking-tight text-white">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600 text-sm font-bold text-white">A</span>
                <span>ArcMove <span class="text-emerald-400">Admin</span></span>
            </a>
            <p class="mt-2 text-sm text-slate-400">Panel Operasional Lisensi, Transaksi, &amp; Rilis APK</p>
        </div>

        <div class="card">
            @if (session('success'))
                <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Email Administrator</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        autofocus
                        autocomplete="email"
                        value="{{ old('email') }}"
                        placeholder="admin@arcmove.web.id"
                        class="input-field mt-1.5"
                    >
                    @error('email')
                        <p class="input-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="input-field mt-1.5"
                    >
                    @error('password')
                        <p class="input-error">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2.5 text-sm text-slate-600">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                        class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                    >
                    <span>Ingat sesi saya</span>
                </label>

                <button type="submit" class="btn-primary w-full py-3">
                    Masuk ke Panel Admin
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-slate-500">
            Akses terbatas hanya untuk administrator resmi ArcMove.
        </p>
    </div>
</body>
</html>
