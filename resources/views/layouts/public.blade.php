<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'ArcMove — Aplikasi Analisis Papan Catur & Pelatih Evaluasi Langkah Berbasis Engine Stockfish')</title>
    <meta name="description" content="@yield('meta_description', 'Aplikasi Analisis Papan Catur & Pelatih Evaluasi Langkah Berbasis Engine Stockfish untuk Android ARM64. Ringan, tanpa root, dan mendukung mode offline hingga 48 jam.')">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased">
    @hasSection('navbar')
        @yield('navbar')
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    @hasSection('footer')
        @yield('footer')
    @endif

    @stack('scripts')
</body>
</html>
