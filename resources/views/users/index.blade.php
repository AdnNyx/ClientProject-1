@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('surface', 'dark')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-white tracking-tight">Manajemen Pengguna & Hak Akses</h1>
                <p class="mt-1 text-sm text-ink-muted-strong">Kelola akun Supervisor PKB dan Petugas Penguji aktif.</p>
            </div>
            <a href="{{ route('users.create') }}"
               class="inline-flex items-center justify-center h-10 px-5 rounded-md bg-brand hover:bg-brand-active text-ink text-sm font-semibold transition-colors">
                + Tambah Akun Petugas
            </a>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('users.index') }}" class="bg-surface-card-dark border border-hairline-dark rounded-lg p-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-7">
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari nama, username, email, atau NIP/NRP..."
                       class="w-full h-10 px-3.5 rounded-lg bg-canvas-dark border border-hairline-dark text-sm text-white placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-status-info">
            </div>
            <div class="sm:col-span-3">
                <select name="role"
                        class="w-full h-10 px-3 rounded-lg bg-canvas-dark border border-hairline-dark text-sm text-white focus:outline-none focus:ring-2 focus:ring-status-info">
                    <option value="">Semua Peran</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->value }}" {{ $roleFilter === $role->value ? 'selected' : '' }}>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 h-10 rounded-md bg-brand hover:bg-brand-active text-ink text-sm font-semibold transition-colors">
                    Filter
                </button>
                @if($search !== '' || $roleFilter !== '')
                    <a href="{{ route('users.index') }}" class="inline-flex items-center justify-center px-3 h-10 rounded-md border border-hairline-dark text-xs text-ink-muted-strong hover:text-white">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Users Table --}}
        <div class="bg-surface-card-dark border border-hairline-dark rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-hairline-dark text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                            <th class="px-5 py-3.5">Nama Lengkap</th>
                            <th class="px-5 py-3.5">NIP / NRP</th>
                            <th class="px-5 py-3.5">Username & Email</th>
                            <th class="px-5 py-3.5">Peran</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline-dark text-sm">
                        @forelse($users as $userItem)
                            <tr class="hover:bg-surface-elevated-dark/60 transition-colors">
                                <td class="px-5 py-3.5 font-medium text-white">
                                    {{ $userItem->name }}
                                    @if(auth()->id() === $userItem->id)
                                        <span class="ml-1.5 text-[11px] font-mono-num text-brand">(Anda)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-mono-num text-ink-muted-strong">{{ $userItem->nip_nrp ?? '—' }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="font-mono-num text-white">{{ $userItem->username }}</div>
                                    <div class="text-xs text-ink-muted">{{ $userItem->email }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold uppercase border {{ $userItem->isAdmin() ? 'bg-brand/15 text-brand border-brand/30' : 'bg-surface-elevated-dark text-ink-dark border-hairline-dark' }}">
                                        {{ $userItem->role->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($userItem->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-sm text-xs font-mono-num font-semibold bg-status-layak/15 text-status-layak border border-status-layak/30">
                                            <span class="h-1.5 w-1.5 rounded-full bg-status-layak"></span> AKTIF
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-sm text-xs font-mono-num font-semibold bg-status-tidak/15 text-status-tidak border border-status-tidak/30">
                                            <span class="h-1.5 w-1.5 rounded-full bg-status-tidak"></span> NONAKTIF
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('users.edit', $userItem) }}"
                                       class="inline-flex items-center px-3 py-1.5 rounded-sm text-xs font-medium border border-hairline-dark text-ink-dark hover:bg-surface-elevated-dark">
                                        Edit
                                    </a>

                                    @if(auth()->id() !== $userItem->id)
                                        <button type="button"
                                                @click="$dispatch('open-confirm-toggle-user', {
                                                    action: '{{ route('users.toggle-status', $userItem) }}',
                                                    method: 'PATCH',
                                                    title: '{{ $userItem->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}',
                                                    message: 'Apakah Anda yakin ingin {{ $userItem->is_active ? 'menonaktifkan' : 'mengaktifkan kembali' }} akun {{ $userItem->name }}?'
                                                })"
                                                class="inline-flex items-center px-3 py-1.5 rounded-sm text-xs font-medium border {{ $userItem->is_active ? 'border-status-tidak/40 text-status-tidak hover:bg-status-tidak/10' : 'border-status-layak/40 text-status-layak hover:bg-status-layak/10' }}">
                                            {{ $userItem->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-ink-muted">Tidak ada pengguna ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="px-5 py-4 border-t border-hairline-dark">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>

    <x-confirm-modal name="toggle-user" confirmText="Konfirmasi" variant="primary" />
@endsection
