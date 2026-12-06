@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])
@php
    $variantClass = match ($variant) {
        'secondary', 'outline' => 'btn-outline-secondary',
        'danger', 'destructive' => 'btn-danger',
        'success' => 'btn-success',
        default => 'btn-theme',
    };
    $sizeClass = match ($size) {
        'sm' => 'btn-sm',
        'lg' => 'btn-lg',
        default => '',
    };
@endphp
<button
    type="{{ $type }}"
    {{ $attributes->only(['id', 'name', 'value', 'disabled', 'title', 'aria-label', 'data-testid', 'onclick'])->merge(['class' => trim("btn {$variantClass} {$sizeClass}")]) }}
>
    {{ $slot }}
</button>
