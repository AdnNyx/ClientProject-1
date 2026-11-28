@props([
    'title',
    'value' => '0',
    'tone' => 'default',
    'subtitle' => null,
])

@php
    $valueColor = match ($tone) {
        'layak' => 'text-status-layak',
        'perhatian' => 'text-brand',
        'tidak' => 'text-status-tidak',
        default => 'text-white',
    };

    $accentBar = match ($tone) {
        'layak' => 'bg-status-layak',
        'perhatian' => 'bg-brand',
        'tidak' => 'bg-status-tidak',
        default => 'bg-hairline-dark',
    };
@endphp

<div {{ $attributes->merge(['class' => 'bg-surface-card-dark border border-hairline-dark rounded-xl p-5 flex flex-col justify-between gap-3']) }}>
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-medium uppercase tracking-wider text-ink-muted">{{ $title }}</span>
        <span class="h-2 w-2 rounded-full {{ $accentBar }}"></span>
    </div>
    <div>
        <div class="font-mono-num text-[32px] leading-none font-bold tracking-tight {{ $valueColor }}">
            {{ $value }}
        </div>
        @if($subtitle)
            <p class="mt-2 text-xs font-mono-num text-ink-muted-strong">{{ $subtitle }}</p>
        @endif
    </div>
</div>
