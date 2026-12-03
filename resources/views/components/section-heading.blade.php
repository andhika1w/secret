@props([
    'badge' => null,
    'badgeVariant' => 'biru',
    'accentWord' => null,
    'title',
    'headingId' => null,
    'description' => null,
    'centered' => true,
    'onDark' => false,
])

<div {{ $attributes->class([
    'flex flex-col gap-3',
    'items-center text-center' => $centered,
    'items-start text-left sm:flex-row sm:items-end sm:justify-between' => ! $centered,
]) }}>
    <div @class(['min-w-0', 'flex flex-col items-center' => $centered])>
        <span aria-hidden="true" class="mb-3 block h-1 w-10 rounded-full bg-[#FF6600]"></span>

        @if ($badge)
            <x-badge :variant="$onDark ? 'gelap' : $badgeVariant" class="px-3 py-1 text-[11px] font-bold tracking-wider uppercase">
                {{ $badge }}
            </x-badge>
        @endif

        <h2
            @if ($headingId) id="{{ $headingId }}" @endif
            @class([
                'mt-3 text-3xl font-bold tracking-tight sm:text-4xl',
                'text-white' => $onDark,
                'text-[var(--navy)]' => ! $onDark,
            ])
        >
            @if ($accentWord)
                <span class="text-[#FF6600]">{{ $accentWord }}</span>
                <span class="heading-highlight">{{ $title }}</span>
            @else
                <span class="heading-highlight">{{ $title }}</span>
            @endif
        </h2>

        <span aria-hidden="true" class="mt-3 block h-1 w-14 rounded-full bg-[#0082FF]"></span>

        @if ($description)
            <p @class([
                'mt-3 max-w-2xl text-sm leading-relaxed sm:text-base',
                'text-sky-100/85' => $onDark,
                'text-[var(--ink-muted)]' => ! $onDark,
            ])>
                {{ $description }}
            </p>
        @endif
    </div>

    @if (isset($aksi))
        <div @class(['shrink-0', 'mt-2' => $centered])>
            {{ $aksi }}
        </div>
    @endif
</div>
