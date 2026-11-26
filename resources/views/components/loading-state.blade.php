@props([
    'message' => 'Loading analytics data...',
    'rows' => 3,
])

<div {{ $attributes->merge(['class' => 'p-4 text-center']) }}>
    <div class="spinner-border text-primary mb-3" role="status" style="width: 2.25rem; height: 2.25rem;">
        <span class="visually-hidden">Loading...</span>
    </div>
    <div class="text-secondary small fw-medium mb-3">{{ $message }}</div>

    <div class="w-100 max-w-md mx-auto">
        @for ($i = 0; $i < $rows; $i++)
            <div class="ls-skeleton-box w-100 mb-2" style="height: 18px; opacity: {{ 1 - ($i * 0.25) }};"></div>
        @endfor
    </div>
</div>
