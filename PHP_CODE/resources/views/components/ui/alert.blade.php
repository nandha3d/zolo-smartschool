@props([
    'variant' => 'info',
    'title' => null,
])
@php
    $variantClass = match ($variant) {
        'success' => 'alert-success',
        'danger', 'destructive' => 'alert-danger',
        'warning' => 'alert-warning',
        default => 'alert-info',
    };
@endphp
<div role="alert" {{ $attributes->only(['id', 'data-testid'])->merge(['class' => "alert {$variantClass}"]) }}>
    @if ($title)
        <strong class="d-block mb-1">{{ $title }}</strong>
    @endif
    {{ $slot }}
</div>
