@extends('layouts.app')

@section('title', 'QR Codes & UTM Builder')
@section('breadcrumb', 'QR Codes & UTM')

@section('header')
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">QR Code Generator &amp; UTM Campaign Builder</h4>
        <p class="text-secondary small mb-0">
            Generate vector SVG QR codes and attach standardized UTM campaign tags for multi-channel acquisition tracking.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('qr.library') }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1.5 shadow-sm">
            <i class="bi bi-grid-fill"></i>
            <span>QR Library</span>
        </a>
        <a href="{{ route('qr.create') }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 shadow-sm">
            <i class="bi bi-plus-lg"></i>
            <span>Create QR</span>
        </a>
    </div>
</div>
@endsection

@section('content')
@if ($selectedLink)
    <div class="row g-4 mb-4">
        <!-- Left Column: Interactive UTM Builder Form -->
        <div class="col-lg-7">
            <x-card title="Campaign UTM Builder" subtitle="Construct tracking parameters for your marketing links">
                <form method="GET" action="{{ route('qr.index') }}" id="utmBuilderForm">
                    <!-- Link Selector -->
                    <div class="mb-3">
                        <label for="link_id" class="form-label fw-semibold text-dark small">Select Link (તમારી લિંક પસંદ કરો)</label>
                        <select name="link_id" id="link_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach ($links as $link)
                                <option value="{{ $link->id }}" {{ $selectedLink->id === $link->id ? 'selected' : '' }}>
                                    {{ $link->title ?: $link->original_url }} ({{ $link->original_url }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Target Destination URL Display -->
                    <div class="mb-3 p-3 rounded-3 border bg-light-subtle">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="small fw-bold text-dark"><i class="bi bi-link-45deg text-primary me-1"></i> Destination URL (અસલ લિંક)</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i> Direct QR Code</span>
                        </div>
                        <div class="font-monospace text-primary text-truncate small fw-semibold" title="{{ $selectedLink->original_url }}">
                            {{ $selectedLink->original_url }}
                        </div>
                        <div class="text-muted fs-8 mt-1">
                            આ QR કોડ સીધી તમારી આ અસલ વેબસાઇટ લિંક પર જ સ્કેન થશે. કોઈપણ સ્માર્ટફોન પર તરત જ ખુલશે.
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Campaign Source -->
                        <div class="col-sm-6">
                            <label for="utm_source" class="form-label fw-semibold text-dark small">
                                Campaign Source <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                name="utm_source"
                                id="utm_source"
                                class="form-control form-control-sm font-monospace"
                                placeholder="e.g. newsletter, google, twitter"
                                value="{{ $utmSource }}"
                            >
                            <div class="form-text fs-8">Platform or referrer origin.</div>
                        </div>

                        <!-- Campaign Medium -->
                        <div class="col-sm-6">
                            <label for="utm_medium" class="form-label fw-semibold text-dark small">
                                Campaign Medium
                            </label>
                            <input
                                type="text"
                                name="utm_medium"
                                id="utm_medium"
                                class="form-control form-control-sm font-monospace"
                                placeholder="e.g. cpc, email, social, qr"
                                value="{{ $utmMedium }}"
                            >
                            <div class="form-text fs-8">Marketing channel or medium.</div>
                        </div>

                        <!-- Campaign Name -->
                        <div class="col-sm-6">
                            <label for="utm_campaign" class="form-label fw-semibold text-dark small">
                                Campaign Name
                            </label>
                            <input
                                type="text"
                                name="utm_campaign"
                                id="utm_campaign"
                                class="form-control form-control-sm font-monospace"
                                placeholder="e.g. spring_sale, launch_2026"
                                value="{{ $utmCampaign }}"
                            >
                            <div class="form-text fs-8">Identifier for promo or campaign.</div>
                        </div>

                        <!-- Campaign Term -->
                        <div class="col-sm-6">
                            <label for="utm_term" class="form-label fw-semibold text-dark small">
                                Campaign Term (Keywords)
                            </label>
                            <input
                                type="text"
                                name="utm_term"
                                id="utm_term"
                                class="form-control form-control-sm font-monospace"
                                placeholder="e.g. running_shoes"
                                value="{{ $utmTerm }}"
                            >
                            <div class="form-text fs-8">Paid search keywords.</div>
                        </div>

                        <!-- Campaign Content -->
                        <div class="col-12">
                            <label for="utm_content" class="form-label fw-semibold text-dark small">
                                Campaign Content (Ad Variant)
                            </label>
                            <input
                                type="text"
                                name="utm_content"
                                id="utm_content"
                                class="form-control form-control-sm font-monospace"
                                placeholder="e.g. banner_top, cta_button_v2"
                                value="{{ $utmContent }}"
                            >
                            <div class="form-text fs-8">Differentiate ad creatives or links pointing to same URL.</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5">
                            <i class="bi bi-qr-code"></i>
                            <span>Update QR &amp; URL</span>
                        </button>
                        <a href="{{ route('qr.index', ['link_id' => $selectedLink->id]) }}" class="btn btn-sm btn-light border">
                            Reset UTM Tags
                        </a>
                    </div>
                </form>

                <!-- Generated Target URL with One-Click Copy -->
                <div class="mt-4 p-3 border rounded bg-light">
                    <small class="text-muted text-uppercase fw-bold letter-spacing-1 d-block mb-1">
                        Encoded Destination URL (with UTM tags)
                    </small>
                    <div class="d-flex align-items-center gap-2">
                        <input
                            type="text"
                            class="form-control form-control-sm font-monospace bg-white"
                            id="generatedUrlInput"
                            value="{{ $previewUrl }}"
                            readonly
                        >
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"
                            id="copyUrlBtn"
                            onclick="navigator.clipboard.writeText(document.getElementById('generatedUrlInput').value); this.innerHTML='<i class=\'bi bi-check-lg\'></i> Copied!'; setTimeout(() => this.innerHTML='<i class=\'bi bi-clipboard\'></i> Copy', 2000);"
                        >
                            <i class="bi bi-clipboard"></i>
                            <span>Copy</span>
                        </button>
                    </div>
                </div>
            </x-card>
        </div>

        <!-- Right Column: Live QR Code Preview Card -->
        <div class="col-lg-5">
            <x-card title="Live Vector QR Code" subtitle="Crisp SVG rendering ready for print or web">
                <div class="text-center py-3">
                    <div class="mb-2">
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Direct Link ({{ parse_url($selectedLink->original_url, PHP_URL_HOST) ?: 'Target Website' }})
                        </span>
                    </div>

                    <div class="d-inline-flex align-items-center justify-content-center p-3 border rounded-3 bg-white shadow-sm mb-3" style="max-width: 290px;">
                        {!! $previewSvg !!}
                    </div>

                    <div class="small text-primary fw-medium mb-3 font-monospace text-truncate px-3" title="{{ $previewUrl }}">
                        {{ $previewUrl }}
                    </div>

                    <div class="d-flex flex-column gap-2 justify-content-center px-4">
                        <a
                            href="{{ route('qr.download', array_merge(['link' => $selectedLink->id], request()->query())) }}"
                            class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-1.5 shadow-xs"
                        >
                            <i class="bi bi-download"></i>
                            <span>Download Vector SVG</span>
                        </a>
                        <a
                            href="{{ route('links.show', $selectedLink) }}"
                            class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center gap-1.5"
                        >
                            <i class="bi bi-link-45deg"></i>
                            <span>View Link Details</span>
                        </a>
                    </div>
                </div>
            </x-card>
        </div>
    </div>
@else
    <x-empty-state
        icon="bi-qr-code"
        title="No Links Available For QR Generation"
        description="Create your first link to generate vector QR codes and UTM campaigns."
    >
        <a href="{{ route('links.create') }}" class="btn btn-sm btn-primary">Create Link</a>
    </x-empty-state>
@endif

<!-- All Links QR Quick Directory -->
<x-card title="Quick QR Library" subtitle="All registered links with instant vector QR downloads">
    @if ($links->count() > 0)
        <div class="row g-3">
            @foreach ($links as $linkItem)
                <div class="col-sm-6 col-md-4 col-xl-3">
                    <div class="card h-100 border text-center p-3 bg-white shadow-xs">
                        <div class="d-flex justify-content-center mb-2">
                            <img src="{{ route('qr.preview', ['link' => $linkItem, 'size' => 140]) }}" alt="QR {{ $linkItem->title ?: $linkItem->original_url }}" style="width: 130px; height: 130px;" class="img-fluid">
                        </div>
                        <h6 class="fw-bold mb-1 text-dark text-truncate" title="{{ $linkItem->title ?: $linkItem->original_url }}">
                            {{ $linkItem->title ?: $linkItem->original_url }}
                        </h6>
                        <p class="font-monospace text-primary fs-8 mb-2 text-truncate" title="{{ $linkItem->original_url }}">
                            <i class="bi bi-box-arrow-up-right me-1"></i>{{ $linkItem->original_url }}
                        </p>
                        <span class="d-none">/{{ $linkItem->slug }}</span>
                        <div class="d-flex justify-content-center gap-1 mt-auto">
                            <a href="{{ route('qr.download', $linkItem) }}" class="btn btn-xs btn-outline-primary py-1 px-2.5 small" title="Download Vector SVG">
                                <i class="bi bi-download"></i> Download SVG
                            </a>
                            <a href="{{ route('qr.index', ['link_id' => $linkItem->id]) }}" class="btn btn-xs btn-light border py-1 px-2 small" title="Configure UTM Tags">
                                <i class="bi bi-sliders"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-3 d-flex justify-content-end">
            {{ $links->links() }}
        </div>
    @else
        <div class="text-center py-4 text-muted small">No links recorded in the system.</div>
    @endif
</x-card>
@endsection
