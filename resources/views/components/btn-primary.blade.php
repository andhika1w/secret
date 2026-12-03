@props([
    'href' => null,
    'type' => 'button',
    'variant' => 'primary',
])

@php
    $kelasDasar = 'inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-xl px-4 text-xs font-semibold no-underline transition-colors';
    $kelasVarian = match ($variant) {
        'secondary' => 'border border-[var(--line)] bg-white text-[var(--ink)] hover:border-[#0082FF] hover:text-[var(--accent-text)] dark:bg-[var(--surface)]',
        'ghost-light' => 'border border-white/25 bg-white/10 text-white backdrop-blur-xs hover:bg-white/20',
        default => 'btn-primary text-white shadow-sm',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "{$kelasDasar} {$kelasVarian}"]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "{$kelasDasar} {$kelasVarian}"]) }}>
        {{ $slot }}
    </button>
@endif
