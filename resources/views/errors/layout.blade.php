<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') — @yield('title') | ArcMove</title>
    <link rel="icon" type="image/png" href="{{ asset('images/arcmove-logo.png') }}">
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-lg text-center">
        <div class="card p-8 sm:p-10">
            <div class="mb-4 flex justify-center">
                <img
                    src="{{ asset('images/arcmove-logo.png') }}"
                    alt="Logo ArcMove"
                    class="h-12 w-12 rounded-xl object-cover shadow-xs ring-1 ring-slate-200"
                >
            </div>

            <span class="inline-flex items-center rounded-full bg-slate-900 px-3.5 py-1 font-mono text-xs font-bold tracking-wider text-sky-400">
                HTTP @yield('code')
            </span>

            <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                @yield('title')
            </h1>

            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                @yield('message')
            </p>

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ url('/') }}" class="btn-primary">
                    Kembali ke Beranda
                </a>
                <a href="{{ url('/cek-pesanan') }}" class="btn-secondary">
                    Cek Pesanan
                </a>
            </div>
        </div>

        <p class="mt-5 text-xs text-slate-500">
            ArcMove Platform &bull; Dukungan: {{ config('arcmove.support_email', 'support@arcmove.web.id') }}
        </p>
    </div>
</body>
</html>
