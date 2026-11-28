<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk Sistem') — {{ config('app.name', 'PKB Tire Inspection') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-canvas-dark text-ink-dark antialiased">
    <main class="flex-1 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-[420px]">
            @yield('content')
        </div>
    </main>

    <footer class="app-footer bg-surface-soft-light text-ink border-t border-hairline-light">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
            <span class="font-medium">Unit Pelaksana Teknis Pengujian Kendaraan Bermotor (UPT PKB)</span>
            <span class="text-ink-muted font-mono-num">High-Contrast Telemetry System</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
