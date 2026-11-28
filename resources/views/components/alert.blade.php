@props([
    'type' => 'info',
    'surface' => 'dark',
    'dismissible' => true,
])

@php
    $isLight = $surface === 'light';

    $styles = $isLight ? [
        'success' => 'bg-[#E6F9F1] border-[#0ECB81]/50 text-[#086E44]',
        'warning' => 'bg-[#FEF7DB] border-[#F0B90B]/60 text-[#7A5A00]',
        'error' => 'bg-[#FDECEF] border-[#F6465D]/50 text-[#9E1629]',
        'info' => 'bg-[#EFF6FF] border-[#3B82F6]/40 text-[#1D4ED8]',
    ] : [
        'success' => 'bg-status-layak/10 border-status-layak/30 text-status-layak',
        'warning' => 'bg-brand/10 border-brand/30 text-brand',
        'error' => 'bg-status-tidak/10 border-status-tidak/30 text-status-tidak',
        'info' => 'bg-status-info/10 border-status-info/30 text-[#93C5FD]',
    ];

    $alertStyle = $styles[$type] ?? $styles['info'];
@endphp

<div x-data="{ open: true }"
     x-show="open"
     role="alert"
     {{ $attributes->merge(['class' => "flex items-start justify-between gap-3 px-4 py-3 rounded-lg border text-sm {$alertStyle}"]) }}>
    <div class="flex-1 leading-relaxed">
        {{ $slot }}
    </div>
    @if($dismissible)
        <button type="button"
                @click="open = false"
                class="shrink-0 opacity-75 hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-status-info rounded p-0.5"
                aria-label="Tutup pemberitahuan">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    @endif
</div>
