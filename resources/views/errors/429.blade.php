@extends('layouts.guest')

@section('title', '429 — Terlalu Banyak Percobaan')

@section('content')
    <div class="bg-surface-card-dark border border-hairline-dark rounded-xl p-8 text-center">
        <span class="inline-block font-mono-num text-xs font-semibold uppercase tracking-widest px-2.5 py-1 rounded-sm bg-status-tidak/15 text-status-tidak border border-status-tidak/30">
            HTTP 429 Too Many Requests
        </span>
        <h1 class="mt-4 text-xl font-semibold text-white">Terlalu Banyak Percobaan Login</h1>
        <p class="mt-2 text-sm text-ink-muted-strong">
            Percobaan login gagal melebihi batas keamanan. Silakan coba kembali dalam
            <span class="font-mono-num font-semibold text-brand">{{ $seconds ?? 60 }} detik</span>.
        </p>
        <div class="mt-6">
            <a href="{{ route('login') }}"
               class="inline-flex items-center justify-center px-5 h-10 rounded-md bg-brand hover:bg-brand-active text-ink text-sm font-semibold transition-colors">
                Kembali ke Halaman Login
            </a>
        </div>
    </div>
@endsection
