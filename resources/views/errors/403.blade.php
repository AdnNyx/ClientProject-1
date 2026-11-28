@extends('layouts.guest')

@section('title', '403 — Akses Ditolak')

@section('content')
    <div class="bg-surface-card-dark border border-hairline-dark rounded-xl p-8 text-center">
        <span class="inline-block font-mono-num text-xs font-semibold uppercase tracking-widest px-2.5 py-1 rounded-sm bg-status-tidak/15 text-status-tidak border border-status-tidak/30">
            HTTP 403 Forbidden
        </span>
        <h1 class="mt-4 text-xl font-semibold text-white">Akses Ditolak</h1>
        <p class="mt-2 text-sm text-ink-muted-strong">
            Anda tidak memiliki kewenangan peran untuk mengakses modul atau melakukan tindakan ini.
        </p>
        <div class="mt-6">
            <a href="{{ auth()->check() && Route::has('dashboard') ? route('dashboard') : route('login') }}"
               class="inline-flex items-center justify-center px-5 h-10 rounded-md bg-brand hover:bg-brand-active text-ink text-sm font-semibold transition-colors">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
@endsection
