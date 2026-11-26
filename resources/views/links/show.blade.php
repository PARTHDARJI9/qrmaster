@extends('layouts.app')

@section('title', $link->title)
@section('breadcrumb')
<a href="{{ route('links.index') }}" class="text-decoration-none text-muted">Links</a> / Details
@endsection

@section('header')
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h4 class="fw-bold text-dark mb-0">{{ $link->title }}</h4>
            @if ($link->isExpired())
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Expired</span>
            @elseif ($link->status === 'inactive')
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill">Inactive</span>
            @else
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Active</span>
            @endif

            @if ($link->isPasswordProtected())
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill" title="Password protected">
                    <i class="bi bi-lock-fill"></i> Protected
                </span>
            @endif
        </div>
        <p class="text-secondary small mb-0">Created on {{ $link->created_at->format('F d, Y \a\t H:i T') }}</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('analytics.index', ['link_id' => $link->id]) }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
            <i class="bi bi-graph-up"></i>
            <span>Deep Insights</span>
        </a>
        <a href="{{ route('links.edit', $link) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-pencil"></i>
            <span>Edit</span>
        </a>
        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
            <i class="bi bi-trash"></i>
            <span>Delete</span>
        </button>
        <a href="{{ route('links.index') }}" class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Back</span>
        </a>
    </div>
</div>
@endsection

@section('content')
<!-- Short Link Hero Card with One-Click Copy -->
<div class="card shadow-sm border bg-white p-4 mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-7">
            <small class="text-muted text-uppercase fw-bold letter-spacing-1 d-block mb-1">Short URL</small>
            <div class="d-flex align-items-center gap-2">
                <span class="fs-5 font-monospace fw-bold text-primary" id="shortUrlText">
                    {{ url('/' . $link->slug) }}
                </span>
                <button
                    type="button"
                    class="btn btn-sm btn-outline-primary copy-btn"
                    data-copy-target="{{ url('/' . $link->slug) }}"
                    data-bs-toggle="tooltip"
                    title="Copy to clipboard"
                >
                    <i class="bi bi-clipboard me-1"></i>
                    <span>Copy</span>
                </button>
                <a
                    href="{{ url('/' . $link->slug) }}"
                    target="_blank"
                    class="btn btn-sm btn-light border text-secondary"
                    data-bs-toggle="tooltip"
                    title="Test redirect in new tab"
                >
                    <i class="bi bi-box-arrow-up-right"></i>
                </a>
            </div>
        </div>
        <div class="col-md-5 border-start-md ps-md-4">
            <small class="text-muted text-uppercase fw-bold letter-spacing-1 d-block mb-1">Original Destination</small>
            <div class="text-truncate">
                <a href="{{ $link->original_url }}" target="_blank" rel="noopener noreferrer" class="text-dark fw-medium text-decoration-none" title="{{ $link->original_url }}">
                    <i class="bi bi-link-45deg text-primary me-1"></i>
                    <span>{{ $link->original_url }}</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Details & Metrics Grid -->
<div class="row g-4 mb-4">
    <!-- Left Column: Details & Notes -->
    <div class="col-lg-8">
        <x-card title="Link Configuration" subtitle="Metadata, tags, and routing settings">
            <div class="row g-3 small">
                <div class="col-sm-6">
                    <div class="p-3 border rounded bg-light">
                        <div class="text-muted mb-1">Slug Identifier</div>
                        <div class="fw-bold font-monospace text-dark">{{ $link->slug }}</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 border rounded bg-light">
                        <div class="text-muted mb-1">Status &amp; Redirect Rule</div>
                        <div class="fw-bold text-dark">
                            {{ ucfirst($link->status) }} &middot; HTTP 302 Redirect
                        </div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 border rounded bg-light">
                        <div class="text-muted mb-1">Expiration Window</div>
                        <div class="fw-bold text-dark">
                            {{ $link->expires_at ? $link->expires_at->format('M d, Y H:i T') : 'Never Expiring' }}
                        </div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 border rounded bg-light">
                        <div class="text-muted mb-1">Protection Layer</div>
                        <div class="fw-bold text-dark">
                            {{ $link->isPasswordProtected() ? 'Password Required' : 'Public Access (None)' }}
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="p-3 border rounded bg-white">
                        <div class="text-muted mb-1">Tags</div>
                        <div>
                            @forelse ($link->tags as $tag)
                                <span class="badge rounded-pill me-1 text-white fs-7" style="background-color: {{ $tag->color ?? '#1e40af' }};">
                                    {{ $tag->name }}
                                </span>
                            @empty
                                <span class="text-muted">No tags assigned.</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                @if ($link->description)
                    <div class="col-12">
                        <div class="p-3 border rounded bg-white">
                            <div class="text-muted mb-1">Description / Notes</div>
                            <div class="text-dark">{{ $link->description }}</div>
                        </div>
                    </div>
                @endif
            </div>
        </x-card>
    </div>

    <!-- Right Column: Quick Metrics & Traffic Summary -->
    <div class="col-lg-4">
        <!-- Performance Metric Summary -->
        <x-card title="Traffic Summary (30d)" subtitle="Click event counter &amp; visitors">
            <div class="text-center py-2">
                <div class="display-5 fw-bold text-primary mb-1">{{ number_format($link->total_clicks) }}</div>
                <div class="text-muted small">All-Time Recorded Redirects</div>
            </div>

            <hr class="my-3 text-muted">

            <div class="d-flex align-items-center justify-content-between small text-secondary">
                <span>Unique Visitors (Est.):</span>
                <span class="fw-bold text-dark">{{ number_format($summary['unique_visitors']) }}</span>
            </div>
            <div class="d-flex align-items-center justify-content-between small text-secondary mt-2">
                <span>Human Traffic:</span>
                <span class="fw-bold text-success">{{ number_format($summary['human_clicks']) }}</span>
            </div>
            <div class="d-flex align-items-center justify-content-between small text-secondary mt-2">
                <span>Bot Traffic:</span>
                <span class="fw-bold text-warning">{{ number_format($summary['bot_clicks']) }}</span>
            </div>
            <div class="d-flex align-items-center justify-content-between small text-secondary mt-2">
                <span>Top Country:</span>
                <span class="fw-semibold text-dark">{{ $summary['top_country']['code'] ?? 'N/A' }}</span>
            </div>
        </x-card>

        <!-- QR Code Generator Card -->
        <x-card title="QR Code" subtitle="Scan or download vector QR code">
            <div class="text-center py-2">
                <div class="d-inline-flex align-items-center justify-content-center p-2.5 border rounded-3 bg-white shadow-xs mb-3" style="max-width: 200px;">
                    <img src="{{ route('qr.preview', $link) }}" alt="QR Code for {{ $link->slug }}" class="img-fluid" style="width: 170px; height: 170px;">
                </div>
                <div class="d-flex justify-content-center gap-2">
                    <a href="{{ route('qr.download', $link) }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                        <i class="bi bi-download"></i>
                        <span>Download SVG</span>
                    </a>
                    <a href="{{ route('qr.index', ['link_id' => $link->id]) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" title="Build UTM tagged QR">
                        <i class="bi bi-sliders"></i>
                        <span>UTM Builder</span>
                    </a>
                </div>
            </div>
        </x-card>
    </div>
</div>

<!-- 30-Day Link Traffic Trend Chart -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <div>
            <h5 class="card-title fw-bold mb-0 text-dark">Traffic Trend (Last 30 Days)</h5>
            <small class="text-muted">Daily human interactions vs bot crawler events for this short link</small>
        </div>
        <span class="badge bg-light text-secondary border font-monospace">30 Days</span>
    </div>
    <div class="card-body p-4">
        @if ($summary['total_clicks'] > 0)
            <div style="height: 280px; position: relative;">
                <canvas id="linkTrendChart"></canvas>
            </div>
        @else
            <x-empty-state
                icon="bi-graph-up"
                title="No Traffic Recorded Yet"
                description="Once visitors follow this link, a daily traffic graph will appear here."
            />
        @endif
    </div>
</div>

<!-- Recent Clicks Table for this Link -->
<x-card title="Recent Click Logs" subtitle="Latest clicks recorded for this link">
    @if ($recentClicks->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Time</th>
                        <th>Visitor Hash</th>
                        <th>Device &amp; OS</th>
                        <th>Browser</th>
                        <th>Location</th>
                        <th>Classification</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentClicks as $click)
                        <tr>
                            <td class="text-nowrap text-muted font-monospace fs-8">
                                {{ $click->clicked_at ? $click->clicked_at->diffForHumans() : 'Just now' }}
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border font-monospace fs-8">
                                    {{ substr($click->visitor_hash ?? 'none', 0, 8) }}...
                                </span>
                            </td>
                            <td>
                                <span class="text-dark">{{ ucfirst($click->device_type ?? 'desktop') }}</span>
                                <small class="text-muted">({{ $click->operating_system ?? 'Unknown' }})</small>
                            </td>
                            <td>{{ $click->browser ?? 'Unknown' }}</td>
                            <td>
                                @if ($click->country_code)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $click->country_code }}</span>
                                    <span class="text-muted">{{ $click->country_name }}</span>
                                @else
                                    <span class="text-muted">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                @if ($click->is_bot)
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Bot</span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Human</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <x-empty-state icon="bi-activity" title="No Click Logs" description="Clicks will be recorded here when visitors access this URL." />
    @endif
</x-card>

<!-- Delete Confirmation Modal -->
<x-modal id="deleteModal" title="Delete Short Link">
    <p class="text-secondary mb-3">
        Are you sure you want to delete short link <strong>{{ $link->title }}</strong> (<code>{{ $link->slug }}</code>)?
    </p>
    <p class="text-muted small mb-0">
        This action can be recovered via soft-delete restore if needed.
    </p>
    <x-slot:footer>
        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
        <form method="POST" action="{{ route('links.destroy', $link) }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1">
                <i class="bi bi-trash"></i>
                <span>Delete Link</span>
            </button>
        </form>
    </x-slot:footer>
</x-modal>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Copy button
    document.querySelectorAll('.copy-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const textToCopy = btn.getAttribute('data-copy-target');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(textToCopy).then(() => {
                    const originalHtml = btn.innerHTML;
                    btn.innerHTML = '<i class="bi bi-check-lg text-success me-1"></i><span>Copied!</span>';
                    btn.classList.replace('btn-outline-primary', 'btn-success-subtle');
                    setTimeout(() => {
                        btn.innerHTML = originalHtml;
                        btn.classList.replace('btn-success-subtle', 'btn-outline-primary');
                    }, 2000);
                });
            }
        });
    });

    // Chart.js Link Trend
    const linkChartEl = document.getElementById('linkTrendChart');
    if (linkChartEl && window.Chart) {
        new Chart(linkChartEl.getContext('2d'), {
            type: 'line',
            data: {
                labels: @json($timeseries['labels']),
                datasets: [
                    {
                        label: 'Human Visitors',
                        data: @json($timeseries['human']),
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.08)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#2563eb',
                    },
                    {
                        label: 'Bot Crawlers',
                        data: @json($timeseries['bots']),
                        borderColor: '#f59e0b',
                        backgroundColor: 'transparent',
                        borderDash: [5, 5],
                        borderWidth: 1.5,
                        pointRadius: 2,
                        tension: 0.35,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: { boxWidth: 12, font: { size: 12 } }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }
});
</script>
@endpush
