@props([
    'title',
    'value',
    'icon',
    'iconBg' => 'bg-primary-subtle',
    'iconColor' => 'text-primary',
    'badgeText' => null,
    'badgeColor' => 'success',
    'subtext' => null,
])

<div class="card ls-kpi-card shadow-sm border bg-white p-3 mb-3">
    <div class="d-flex align-items-center justify-content-between">
        <div class="flex-grow-1 min-width-0 pe-2">
            <div class="ls-kpi-title mb-1">{{ $title }}</div>
            <div class="ls-kpi-value mb-1">{{ $value }}</div>
            @if ($badgeText || $subtext)
                <div class="d-flex align-items-center gap-1.5 small">
                    @if ($badgeText)
                        <span class="badge bg-{{ $badgeColor }}-subtle text-{{ $badgeColor }} border border-{{ $badgeColor }}-subtle rounded-pill px-2 py-0.5 fs-8">
                            {{ $badgeText }}
                        </span>
                    @endif
                    @if ($subtext)
                        <span class="text-muted small">{{ $subtext }}</span>
                    @endif
                </div>
            @endif
        </div>
        <div class="ls-kpi-icon {{ $iconBg }} {{ $iconColor }}">
            <i class="{{ $icon }}"></i>
        </div>
    </div>
</div>
