@props([
    'status' => 'LAYAK',
    'surface' => 'dark',
    'size' => 'sm',
])

@php
    $normalized = strtoupper($status instanceof \BackedEnum ? (string) $status->value : (string) $status);
    $isLight = $surface === 'light';

    $labels = [
        'LAYAK' => 'LAYAK',
        'PERLU_PERHATIAN' => 'PERLU PERHATIAN',
        'TIDAK_LAYAK' => 'TIDAK LAYAK',
    ];

    $darkClasses = [
        'LAYAK' => 'bg-status-layak/15 text-status-layak border-status-layak/30',
        'PERLU_PERHATIAN' => 'bg-brand/15 text-brand border-brand/30',
        'TIDAK_LAYAK' => 'bg-status-tidak/15 text-status-tidak border-status-tidak/30',
    ];

    $lightClasses = [
        'LAYAK' => 'bg-[#E6F9F1] text-[#0A8A56] border-[#0ECB81]/50',
        'PERLU_PERHATIAN' => 'bg-[#FEF7DB] text-[#8F6A00] border-[#F0B90B]/60',
        'TIDAK_LAYAK' => 'bg-[#FDECEF] text-[#B91C32] border-[#F6465D]/50',
    ];

    $dotClasses = [
        'LAYAK' => 'bg-status-layak',
        'PERLU_PERHATIAN' => $isLight ? 'bg-status-perhatian' : 'bg-brand',
        'TIDAK_LAYAK' => 'bg-status-tidak',
    ];

    $sizeClasses = match ($size) {
        'lg' => 'px-3.5 py-1.5 text-sm gap-2',
        'md' => 'px-2.5 py-1 text-xs gap-1.5',
        default => 'px-2 py-0.5 text-[11px] gap-1.5',
    };

    $badgeClass = $isLight
        ? ($lightClasses[$normalized] ?? 'bg-surface-soft-light text-ink border-hairline-strong')
        : ($darkClasses[$normalized] ?? 'bg-surface-elevated-dark text-ink-dark border-hairline-dark');

    $dotClass = $dotClasses[$normalized] ?? 'bg-ink-muted';
    $label = $labels[$normalized] ?? $normalized;
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center font-mono-num font-semibold uppercase tracking-wide rounded-sm border {$sizeClasses} {$badgeClass}"]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
    <span>{{ $label }}</span>
</span>
