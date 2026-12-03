@props([
    'variant' => 'biru',
])

<span
    {{ $attributes->class([
        'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
        'bg-[#0082FF]/10 text-[#0060BF] dark:text-[#7CC4FF]' => $variant === 'biru',
        'bg-[#FF6600]/10 text-[#C2410C] dark:text-[#FDBA74]' => $variant === 'oranye',
        'bg-[var(--surface-muted)] text-[var(--ink-muted)]' => $variant === 'netral',
        'bg-white/15 text-sky-100 ring-1 ring-inset ring-white/20' => $variant === 'gelap',
    ]) }}
>
    {{ $slot }}
</span>
