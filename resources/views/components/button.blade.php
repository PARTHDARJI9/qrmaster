@props([
    'variant' => 'primary',
    'size' => null,
    'icon' => null,
    'type' => 'button',
])

<button type="{{ $type }}" {{ $attributes->merge(['class' => 'btn btn-' . $variant . ($size ? ' btn-' . $size : '') . ' d-inline-flex align-items-center gap-1.5 fw-medium']) }}>
    @if ($icon)
        <i class="bi {{ $icon }}"></i>
    @endif
    <span>{{ $slot }}</span>
</button>
