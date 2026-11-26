@props([
    'icon' => 'bi-inbox',
    'title' => 'No items found',
    'description' => 'There are currently no items to display in this view.',
])

<div {{ $attributes->merge(['class' => 'ls-empty-state']) }}>
    <div class="ls-empty-icon">
        <i class="bi {{ $icon }}"></i>
    </div>
    <h6>{{ $title }}</h6>
    <p>{{ $description }}</p>
    @if ($slot->isNotEmpty())
        <div class="d-flex align-items-center justify-content-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
