@extends('layouts.guest')

@section('title', 'Masuk Sistem PKB')

@section('content')
    <div class="bg-surface-card-dark border border-hairline-dark rounded-xl p-8">
        <div class="text-center mb-7">
            <div class="inline-flex items-center justify-center h-12 w-12 rounded-lg bg-brand text-ink font-mono-num font-bold text-lg mb-3">
                PKB
            </div>
            <h1 class="text-xl font-semibold text-white tracking-tight">UPT Pengujian Kendaraan Bermotor</h1>
            <p class="mt-1 text-xs text-ink-muted-strong">Sistem Digitalisasi Pemeriksaan Kondisi Ban</p>
        </div>

        @if(session('error'))
            <div class="mb-5">
                <x-alert type="error" surface="dark" :dismissible="false">{{ session('error') }}</x-alert>
            </div>
        @endif

        @if(session('success'))
            <div class="mb-5">
                <x-alert type="success" surface="dark" :dismissible="false">{{ session('success') }}</x-alert>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5">
                <x-alert type="error" surface="dark" :dismissible="false">
                    {{ $errors->first() }}
                </x-alert>
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5" x-data="{ showPassword: false }">
            @csrf

            <div>
                <label for="login" class="block text-xs font-medium uppercase tracking-wider text-ink-muted-strong mb-1.5">
                    Email atau Username
                </label>
                <input id="login"
                       name="login"
                       type="text"
                       value="{{ old('login') }}"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="admin@pkb.go.id atau petugas1"
                       class="w-full h-11 px-3.5 rounded-lg bg-canvas-dark border border-hairline-dark text-sm text-white placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-status-info focus:border-status-info">
            </div>

            <div>
                <label for="password" class="block text-xs font-medium uppercase tracking-wider text-ink-muted-strong mb-1.5">
                    Kata Sandi
                </label>
                <div class="relative">
                    <input id="password"
                           name="password"
                           :type="showPassword ? 'text' : 'password'"
                           required
                           autocomplete="current-password"
                           placeholder="Masukkan kata sandi"
                           class="w-full h-11 pl-3.5 pr-11 rounded-lg bg-canvas-dark border border-hairline-dark text-sm text-white placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-status-info focus:border-status-info">
                    <button type="button"
                            @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-ink-muted hover:text-white focus:outline-none focus:ring-2 focus:ring-status-info rounded-r-lg"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                        <svg x-show="!showPassword" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-xs text-ink-muted-strong cursor-pointer">
                    <input type="checkbox"
                           name="remember"
                           value="1"
                           {{ old('remember') ? 'checked' : '' }}
                           class="h-4 w-4 rounded border-hairline-dark bg-canvas-dark text-brand focus:ring-status-info">
                    <span>Ingat sesi saya</span>
                </label>
            </div>

            <button type="submit"
                    class="w-full h-10 rounded-md bg-brand hover:bg-brand-active text-ink font-semibold text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-status-info">
                Masuk ke Sistem
            </button>
        </form>
    </div>
@endsection
