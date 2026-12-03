@props([
    'id' => null,
    'name' => null,
    'type' => 'text',
    'label' => null,
    'value' => null,
    'errorKey' => null,
])

@php
    $kunciError = $errorKey ?? $name;
    $punyaError = $kunciError !== null && $errors->has($kunciError);
@endphp

<div class="w-full">
    @if ($label)
        <label @if ($id) for="{{ $id }}" @endif class="field-label">
            {{ $label }}
        </label>
    @endif

    <input
        @if ($id) id="{{ $id }}" @endif
        @if ($name) name="{{ $name }}" @endif
        type="{{ $type }}"
        @if ($value !== null) value="{{ $value }}" @endif
        @if ($punyaError) aria-invalid="true" @endif
        {{ $attributes->class([
            'field-input',
            'border-[var(--danger)] focus:border-[var(--danger)]' => $punyaError,
        ]) }}
    >

    @if ($punyaError)
        <p role="alert" class="mt-1.5 text-xs font-medium text-[var(--danger)]">
            {{ $errors->first($kunciError) }}
        </p>
    @endif
</div>
