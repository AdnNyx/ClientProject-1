@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('surface', 'light')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight">Ubah Data Pengguna</h1>
                <p class="mt-1 text-sm text-ink-muted">Perbarui informasi akun <span class="font-mono-num font-medium text-ink">{{ $user->username }}</span>.</p>
            </div>
            <a href="{{ route('users.index') }}" class="px-4 h-10 inline-flex items-center rounded-md border border-hairline-strong text-sm font-medium text-ink hover:bg-surface-soft-light">
                &larr; Kembali
            </a>
        </div>

        @if($errors->any())
            <x-alert type="error" surface="light" :dismissible="false">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" action="{{ route('users.update', $user) }}" class="bg-canvas-light border border-hairline-light rounded-lg p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Nama Lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>

                <div>
                    <label for="username" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" required
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm font-mono-num text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Email Resmi</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>

                <div>
                    <label for="nip_nrp" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">NIP / NRP</label>
                    <input id="nip_nrp" name="nip_nrp" type="text" value="{{ old('nip_nrp', $user->nip_nrp) }}"
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm font-mono-num text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>

                <div>
                    <label for="role" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Peran Sistem</label>
                    <select id="role" name="role" required
                            class="w-full h-10 px-3 rounded-md border border-hairline-strong text-sm text-ink bg-white focus:outline-none focus:ring-2 focus:ring-status-info">
                        @foreach($roles as $role)
                            <option value="{{ $role->value }}" {{ old('role', $user->role->value) === $role->value ? 'selected' : '' }}>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Kata Sandi Baru (Opsional)</label>
                    <input id="password" name="password" type="password" placeholder="Biarkan kosong jika tidak diubah"
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>

                <div class="sm:col-span-2">
                    <label for="is_active" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Status Akun</label>
                    <select id="is_active" name="is_active" class="w-full sm:w-64 h-10 px-3 rounded-md border border-hairline-strong text-sm text-ink bg-white focus:outline-none focus:ring-2 focus:ring-status-info">
                        <option value="1" {{ (string) old('is_active', $user->is_active ? '1' : '0') === '1' ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ (string) old('is_active', $user->is_active ? '1' : '0') === '0' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="pt-4 border-t border-hairline-light flex justify-end gap-3">
                <a href="{{ route('users.index') }}" class="px-5 h-10 inline-flex items-center rounded-md border border-hairline-strong text-sm font-medium text-ink hover:bg-surface-soft-light">
                    Batal
                </a>
                <button type="submit" class="px-6 h-10 rounded-md bg-brand hover:bg-brand-active text-ink text-sm font-semibold transition-colors">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
