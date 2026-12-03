@props([
    'gradient' => false,
    'tag' => 'div',
])

<{{ $tag }}
    {{ $attributes->merge([
        'class' => 'overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm transition-shadow hover:shadow-md dark:bg-[var(--surface)]',
    ]) }}
>
    @if ($gradient)
        <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
    @endif

    {{ $slot }}
</{{ $tag }}>
