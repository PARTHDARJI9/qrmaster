@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'headerActions' => null,
    'footer' => null,
    'bodyClass' => 'p-4',
])

<div {{ $attributes->merge(['class' => 'card shadow-sm border bg-white mb-4']) }}>
    @if ($title || $headerActions)
        <div class="card-header d-flex align-items-center justify-content-between py-3">
            <div class="d-flex align-items-center gap-2">
                @if ($icon)
                    <i class="{{ $icon }} text-primary fs-5"></i>
                @endif
                <div>
                    <h6 class="fw-bold mb-0 text-dark">{{ $title }}</h6>
                    @if ($subtitle)
                        <small class="text-muted d-block mt-0.5">{{ $subtitle }}</small>
                    @endif
                </div>
            </div>
            @if ($headerActions)
                <div class="d-flex align-items-center gap-2">
                    {{ $headerActions }}
                </div>
            @endif
        </div>
    @endif

    <div class="{{ $bodyClass }}">
        {{ $slot }}
    </div>

    @if ($footer)
        <div class="card-footer bg-light border-top py-2 px-4">
            {{ $footer }}
        </div>
    @endif
</div>
