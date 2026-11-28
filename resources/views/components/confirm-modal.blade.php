@props([
    'name' => 'confirm-modal',
    'title' => 'Konfirmasi Tindakan',
    'message' => 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    'confirmText' => 'Ya, Lanjutkan',
    'cancelText' => 'Batal',
    'variant' => 'danger',
])

@php
    $confirmBtnClass = $variant === 'danger'
        ? 'bg-status-tidak hover:bg-[#E0334B] text-white'
        : 'bg-brand hover:bg-brand-active text-ink';
@endphp

<div x-data="{
        show: false,
        actionUrl: '',
        method: 'POST',
        modalTitle: @js($title),
        modalMessage: @js($message),
        openModal(detail) {
            this.actionUrl = detail?.action || '';
            this.method = (detail?.method || 'POST').toUpperCase();
            if (detail?.title) this.modalTitle = detail.title;
            if (detail?.message) this.modalMessage = detail.message;
            this.show = true;
        }
    }"
    x-on:open-confirm-{{ $name }}.window="openModal($event.detail)"
    x-on:keydown.escape.window="show = false"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75"
    role="dialog"
    aria-modal="true">
    <div @click.away="show = false"
         class="w-full max-w-md bg-surface-card-dark border border-hairline-dark rounded-xl p-6 text-ink-dark">
        <div class="flex items-start justify-between gap-3">
            <h3 class="text-base font-semibold text-white" x-text="modalTitle"></h3>
            <button type="button" @click="show = false" class="text-ink-muted hover:text-white focus:outline-none focus:ring-2 focus:ring-status-info rounded">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <p class="mt-3 text-sm text-ink-muted-strong leading-relaxed" x-text="modalMessage"></p>

        <div class="mt-6 flex items-center justify-end gap-3">
            <button type="button"
                    @click="show = false"
                    class="px-4 h-10 rounded-md border border-hairline-dark text-sm font-medium text-ink-dark hover:bg-surface-elevated-dark focus:outline-none focus:ring-2 focus:ring-status-info">
                {{ $cancelText }}
            </button>

            <form :action="actionUrl" method="POST" class="inline">
                @csrf
                <template x-if="method !== 'POST' && method !== 'GET'">
                    <input type="hidden" name="_method" :value="method">
                </template>
                <button type="submit"
                        class="px-5 h-10 rounded-md text-sm font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-status-info {{ $confirmBtnClass }}">
                    {{ $confirmText }}
                </button>
            </form>
        </div>
    </div>
</div>
