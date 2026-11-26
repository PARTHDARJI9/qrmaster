@props([
    'color' => 'primary',
    'pill' => true,
    'dot' => false,
    'size' => 'sm',
])

@php
    $colorClasses = match ($color) {
        'primary' => 'bg-primary-subtle text-primary border-primary-subtle',
        'secondary' => 'bg-secondary-subtle text-secondary border-secondary-subtle',
        'success' => 'bg-success-subtle text-success border-success-subtle',
        'danger' => 'bg-danger-subtle text-danger border-danger-subtle',
        'warning' => 'bg-warning-subtle text-warning border-warning-subtle',
        'info' => 'bg-info-subtle text-info border-info-subtle',
        'indigo' => 'bg-indigo-subtle text-indigo border-indigo-subtle',
        'dark' => 'bg-dark text-white border-dark',
        default => 'bg-light text-secondary border-secondary-subtle',
    };

    $pillClass = $pill ? 'rounded-pill' : 'rounded-2';
    $sizeClass = $size === 'sm' ? 'px-2 py-0.5 fs-8' : 'px-2.5 py-1 fs-7';
@endphp

<span {{ $attributes->merge(['class' => "badge border d-inline-flex align-items-center gap-1.5 fw-medium {$colorClasses} {$pillClass} {$sizeClass}"]) }}>
    @if ($dot)
        <span class="rounded-circle d-inline-block" style="width: 6px; height: 6px; background-color: currentColor;"></span>
    @endif
    {{ $slot }}
</span>
