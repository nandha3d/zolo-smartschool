@props([
    'variant' => 'neutral',
])
@php
    $variantClass = match ($variant) {
        'success' => 'badge-success',
        'danger', 'destructive' => 'badge-danger',
        'warning' => 'badge-warning',
        'info' => 'badge-info',
        default => 'badge-secondary',
    };
@endphp
<span {{ $attributes->only(['id', 'title', 'data-testid'])->merge(['class' => "badge {$variantClass}"]) }}>
    {{ $slot }}
</span>
