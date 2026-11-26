@props([
    'title' => 'Failed to load content',
    'message' => 'An error occurred while fetching data. Please try again.',
    'retryUrl' => null,
])

<div {{ $attributes->merge(['class' => 'p-4 text-center']) }}>
    <div class="d-inline-flex align-items-center justify-content-center bg-danger-subtle text-danger rounded-circle p-3 mb-3" style="width: 56px; height: 56px;">
        <i class="bi bi-exclamation-octagon fs-3"></i>
    </div>
    <h6 class="fw-bold text-dark mb-1">{{ $title }}</h6>
    <p class="text-secondary small max-w-sm mx-auto mb-3">{{ $message }}</p>

    @if ($retryUrl)
        <a href="{{ $retryUrl }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-clockwise"></i>
            <span>Retry</span>
        </a>
    @elseif ($slot->isNotEmpty())
        {{ $slot }}
    @endif
</div>
