@php
    $surfaceMode = trim($__env->yieldContent('surface', $surface ?? 'dark'));
    $isLight = $surfaceMode === 'light';
    $user = auth()->user();
    $isAdmin = $user && method_exists($user, 'isAdmin') ? $user->isAdmin() : (($user->role ?? null) === 'admin');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem PKB') — {{ config('app.name', 'PKB Tire Inspection') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col {{ $isLight ? 'bg-canvas-light text-ink' : 'bg-canvas-dark text-ink-dark' }} antialiased">
    {{-- Top Navigation Bar (64px Dark Command Header) --}}
    <header class="no-print sticky top-0 z-40 h-16 bg-canvas-dark border-b border-hairline-dark text-ink-dark" x-data="{ mobileMenuOpen: false }">
        <div class="max-w-7xl mx-auto h-full px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}" class="flex items-center gap-2.5 focus:outline-none focus:ring-2 focus:ring-status-info rounded-md px-1 py-0.5">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-brand text-ink font-mono-num font-bold text-sm">
                        PKB
                    </span>
                    <div class="leading-tight">
                        <span class="block text-sm font-semibold tracking-tight text-white">UPT PKB Telemetry</span>
                        <span class="block text-[11px] text-ink-muted">Pemeriksaan Kondisi Ban</span>
                    </div>
                </a>

                @auth
                <nav class="hidden md:flex items-center gap-1" aria-label="Navigasi Utama">
                    @if(Route::has('dashboard'))
                        <a href="{{ route('dashboard') }}"
                           class="px-3 py-2 text-sm font-medium rounded-md transition-colors {{ request()->routeIs('dashboard') ? 'text-brand bg-surface-card-dark' : 'text-ink-muted-strong hover:text-white hover:bg-surface-card-dark/60' }}">
                            Dashboard
                        </a>
                    @endif

                    @if(Route::has('inspections.create'))
                        <a href="{{ route('inspections.create') }}"
                           class="px-3 py-2 text-sm font-medium rounded-md transition-colors {{ request()->routeIs('inspections.create') ? 'text-brand bg-surface-card-dark' : 'text-ink-muted-strong hover:text-white hover:bg-surface-card-dark/60' }}">
                            Pemeriksaan Baru
                        </a>
                    @endif

                    @if(Route::has('inspections.index'))
                        <a href="{{ route('inspections.index') }}"
                           class="px-3 py-2 text-sm font-medium rounded-md transition-colors {{ request()->routeIs('inspections.index', 'inspections.show', 'inspections.report') ? 'text-brand bg-surface-card-dark' : 'text-ink-muted-strong hover:text-white hover:bg-surface-card-dark/60' }}">
                            Riwayat Uji
                        </a>
                    @endif

                    @if(Route::has('vehicles.index'))
                        <a href="{{ route('vehicles.index') }}"
                           class="px-3 py-2 text-sm font-medium rounded-md transition-colors {{ request()->routeIs('vehicles.*') ? 'text-brand bg-surface-card-dark' : 'text-ink-muted-strong hover:text-white hover:bg-surface-card-dark/60' }}">
                            Master Kendaraan
                        </a>
                    @endif

                    @if($isAdmin)
                        @if(Route::has('tire-standards.index'))
                            <a href="{{ route('tire-standards.index') }}"
                               class="px-3 py-2 text-sm font-medium rounded-md transition-colors {{ request()->routeIs('tire-standards.*') ? 'text-brand bg-surface-card-dark' : 'text-ink-muted-strong hover:text-white hover:bg-surface-card-dark/60' }}">
                                Standar Ban
                            </a>
                        @endif

                        @if(Route::has('users.index'))
                            <a href="{{ route('users.index') }}"
                               class="px-3 py-2 text-sm font-medium rounded-md transition-colors {{ request()->routeIs('users.*') ? 'text-brand bg-surface-card-dark' : 'text-ink-muted-strong hover:text-white hover:bg-surface-card-dark/60' }}">
                                Pengguna
                            </a>
                        @endif
                    @endif
                </nav>
                @endauth
            </div>

            <div class="flex items-center gap-3">
                @auth
                    <div class="hidden sm:flex items-center gap-2.5 pr-2 border-r border-hairline-dark">
                        <div class="text-right leading-tight">
                            <p class="text-xs font-semibold text-white">{{ $user->name }}</p>
                            <p class="text-[11px] font-mono-num text-ink-muted">{{ $user->nip_nrp ?? $user->username }}</p>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[11px] font-semibold uppercase tracking-wider {{ $isAdmin ? 'bg-brand/15 text-brand border border-brand/30' : 'bg-surface-elevated-dark text-ink-dark border border-hairline-dark' }}">
                            {{ $isAdmin ? 'Admin' : 'Petugas' }}
                        </span>
                    </div>

                    @if(Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}" class="hidden md:block">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1.5 text-xs font-medium rounded-md border border-hairline-dark text-ink-muted-strong hover:text-white hover:border-ink-muted transition-colors focus:outline-none focus:ring-2 focus:ring-status-info">
                                Keluar
                            </button>
                        </form>
                    @endif

                    <button type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            class="md:hidden inline-flex items-center justify-center p-2 rounded-md border border-hairline-dark text-ink-dark hover:bg-surface-card-dark focus:outline-none focus:ring-2 focus:ring-status-info"
                            aria-label="Buka Menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            <path x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endauth
            </div>
        </div>

        @auth
        {{-- Mobile Dropdown Drawer --}}
        <div x-show="mobileMenuOpen"
             x-cloak
             @click.away="mobileMenuOpen = false"
             class="md:hidden bg-surface-card-dark border-b border-hairline-dark px-4 py-3 space-y-1">
            @if(Route::has('dashboard'))
                <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('dashboard') ? 'text-brand bg-surface-elevated-dark' : 'text-ink-dark' }}">Dashboard</a>
            @endif
            @if(Route::has('inspections.create'))
                <a href="{{ route('inspections.create') }}" class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('inspections.create') ? 'text-brand bg-surface-elevated-dark' : 'text-ink-dark' }}">Pemeriksaan Baru</a>
            @endif
            @if(Route::has('inspections.index'))
                <a href="{{ route('inspections.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('inspections.*') && !request()->routeIs('inspections.create') ? 'text-brand bg-surface-elevated-dark' : 'text-ink-dark' }}">Riwayat Uji</a>
            @endif
            @if(Route::has('vehicles.index'))
                <a href="{{ route('vehicles.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('vehicles.*') ? 'text-brand bg-surface-elevated-dark' : 'text-ink-dark' }}">Master Kendaraan</a>
            @endif
            @if($isAdmin)
                @if(Route::has('tire-standards.index'))
                    <a href="{{ route('tire-standards.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('tire-standards.*') ? 'text-brand bg-surface-elevated-dark' : 'text-ink-dark' }}">Standar Ban</a>
                @endif
                @if(Route::has('users.index'))
                    <a href="{{ route('users.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('users.*') ? 'text-brand bg-surface-elevated-dark' : 'text-ink-dark' }}">Pengguna</a>
                @endif
            @endif
            @if(Route::has('logout'))
                <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-hairline-dark">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 rounded-md text-sm font-medium text-status-tidak hover:bg-surface-elevated-dark">
                        Keluar ({{ $user->name }})
                    </button>
                </form>
            @endif
        </div>
        @endauth
    </header>

    {{-- Main Workspace Container --}}
    <main class="flex-1 w-full">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            @if(session('success'))
                <div class="mb-5">
                    <x-alert type="success" :surface="$surfaceMode">{{ session('success') }}</x-alert>
                </div>
            @endif

            @if(session('warning'))
                <div class="mb-5">
                    <x-alert type="warning" :surface="$surfaceMode">{{ session('warning') }}</x-alert>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5">
                    <x-alert type="error" :surface="$surfaceMode">{{ session('error') }}</x-alert>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    {{-- Global Light Contrast Footer --}}
    <footer class="app-footer no-print bg-surface-soft-light text-ink border-t border-hairline-light mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 font-medium">
                <span class="inline-block h-2 w-2 rounded-full bg-brand"></span>
                <span>UPT Pengujian Kendaraan Bermotor (PKB) — Digitalisasi Pemeriksaan Kondisi Ban</span>
            </div>
            <div class="text-ink-muted font-mono-num">
                Zona Waktu: WIB (Asia/Jakarta) &bull; &copy; {{ date('Y') }}
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
