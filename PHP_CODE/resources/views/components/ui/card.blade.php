@props([
    'title' => null,
    'subtitle' => null,
])
<div {{ $attributes->only(['id', 'data-testid'])->merge(['class' => 'card']) }}>
    @if ($title || $subtitle)
        <div class="card-header">
            @if ($title)
                <h5 class="card-title mb-0">{{ $title }}</h5>
            @endif
            @if ($subtitle)
                <p class="text-muted small mb-0 mt-1">{{ $subtitle }}</p>
            @endif
        </div>
    @endif
    <div class="card-body">
        {{ $slot }}
    </div>
</div>
