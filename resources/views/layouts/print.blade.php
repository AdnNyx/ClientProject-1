<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Laporan Pemeriksaan Ban') — {{ config('app.name', 'PKB Tire Inspection') }}</title>
    @vite(['resources/css/app.css', 'resources/css/print.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-surface-strong-light text-ink antialiased">
    @hasSection('toolbar')
        <div class="no-print sticky top-0 z-30 bg-canvas-dark border-b border-hairline-dark text-ink-dark">
            <div class="max-w-[210mm] mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                @yield('toolbar')
            </div>
        </div>
    @endif

    <main class="py-6 px-4 sm:px-6 print:p-0">
        <div class="print-sheet">
            @yield('content')
        </div>
    </main>

    @stack('scripts')
</body>
</html>
