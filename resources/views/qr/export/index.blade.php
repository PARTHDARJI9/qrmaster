@extends('layouts.app')

@section('title', 'Export & Print Center - ' . ($qrCode->title ?: 'QR Code'))
@section('breadcrumb', 'Export & Print')

@section('content')
<div class="container-fluid px-3 px-lg-4 py-4" x-data="{
    activeTab: 'single',
    format: 'png',
    size: 'medium',
    customSize: 600,
    transparent: false,
    withLogo: true,
    withFrame: true,
    paperSize: 'a4',
    orientation: 'portrait',
    grid: '2x3',
    copies: 6,
    cutLines: true,
    showLabel: true,
    margin: 'standard',
    get downloadUrl() {
        let sz = this.size === 'custom' ? this.customSize : this.size;
        return `{{ route('qr.export.download', $qrCode) }}?format=${this.format}&size=${sz}&transparent=${this.transparent ? 1 : 0}&with_logo=${this.withLogo ? 1 : 0}&with_frame=${this.withFrame ? 1 : 0}`;
    },
    get printSheetUrl() {
        return `{{ route('qr.export.print-sheet', $qrCode) }}?paper_size=${this.paperSize}&orientation=${this.orientation}&grid=${this.grid}&copies=${this.copies}&cut_lines=${this.cutLines ? 1 : 0}&show_label=${this.showLabel ? 1 : 0}&margin=${this.margin}`;
    }
}">
    <!-- Top Header & Breadcrumb Strip -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h4 fw-bold text-dark mb-0">Export &amp; Print Center</h1>
                <span class="badge {{ $qrCode->is_dynamic ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-secondary border' }} px-2.5 py-1 rounded-pill small">
                    {{ $qrCode->is_dynamic ? 'Dynamic QR' : 'Static QR' }}
                </span>
            </div>
            <p class="text-muted small mb-0">
                Generate high-resolution image exports (PNG, SVG, JPG) and print-ready multi-QR sticker sheets for <strong>{{ $qrCode->title ?: $qrCode->public_id }}</strong>.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('qr.analytics.show', $qrCode) }}" class="btn btn-outline-secondary btn-sm shadow-xs d-inline-flex align-items-center gap-1.5 bg-white">
                <i class="bi bi-graph-up-arrow text-primary"></i>
                <span>Analytics</span>
            </a>
            <a href="{{ route('qr.library') }}" class="btn btn-light border btn-sm shadow-xs d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-arrow-left"></i>
                <span>QR Library</span>
            </a>
        </div>
    </div>

    <!-- Mode Selector Tabs -->
    <ul class="nav nav-pills gap-2 p-1.5 bg-white border rounded-3 mb-4 shadow-xs" role="tablist">
        <li class="nav-item flex-fill text-center">
            <button type="button" class="nav-link w-100 py-2.5 d-flex align-items-center justify-content-center gap-2 font-medium"
                    :class="activeTab === 'single' ? 'active shadow-xs' : 'text-secondary'"
                    @click="activeTab = 'single'">
                <i class="bi bi-file-earmark-arrow-down fs-6"></i>
                <span>Single File Export (PNG, SVG, JPG, PDF)</span>
            </button>
        </li>
        <li class="nav-item flex-fill text-center">
            <button type="button" class="nav-link w-100 py-2.5 d-flex align-items-center justify-content-center gap-2 font-medium"
                    :class="activeTab === 'sheet' ? 'active shadow-xs' : 'text-secondary'"
                    @click="activeTab = 'sheet'">
                <i class="bi bi-grid-3x3 fs-6"></i>
                <span>Multi-QR Print Sheet Studio (Stickers / Badges)</span>
            </button>
        </li>
    </ul>

    <div class="row g-4">
        <!-- Left Column: Live QR Preview & Specs (5 Cols) -->
        <div class="col-lg-5">
            <div class="card border shadow-sm rounded-4 bg-white sticky-top" style="top: 80px;">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <span class="fs-8 fw-bold text-uppercase text-muted tracking-wider">Live Preview</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Design Preserved</span>
                </div>

                <div class="card-body p-4 text-center">
                    <div class="p-4 bg-light rounded-4 border d-inline-flex align-items-center justify-content-center shadow-inner mx-auto mb-3" style="max-width: 100%;">
                        <div style="width: 260px; height: 260px; display: flex; align-items: center; justify-content: center;">
                            {!! $svgPreview !!}
                        </div>
                    </div>

                    <!-- QR Details Specifications Table -->
                    <div class="table-responsive text-start mt-3">
                        <table class="table table-sm table-borderless fs-8 mb-0">
                            <tbody>
                                <tr class="border-bottom">
                                    <td class="text-muted ps-0">Name / Title</td>
                                    <td class="text-end fw-semibold text-dark pe-0">{{ $qrCode->title ?: 'Untitled' }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="text-muted ps-0">Public ID</td>
                                    <td class="text-end font-monospace text-dark pe-0">{{ $qrCode->public_id }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="text-muted ps-0">Payload Type</td>
                                    <td class="text-end fw-bold text-primary text-uppercase pe-0">{{ $qrCode->type }}</td>
                                </tr>
                                @if($qrCode->is_dynamic)
                                    <tr class="border-bottom">
                                        <td class="text-muted ps-0">Short Redirect</td>
                                        <td class="text-end font-monospace pe-0">
                                            <a href="{{ $qrCode->short_url }}" target="_blank" class="text-primary text-decoration-none">{{ $qrCode->short_url }}</a>
                                        </td>
                                    </tr>
                                    <tr class="border-bottom">
                                        <td class="text-muted ps-0">Destination URL</td>
                                        <td class="text-end text-truncate pe-0" style="max-width: 200px;" title="{{ $qrCode->destination_url }}">{{ $qrCode->destination_url }}</td>
                                    </tr>
                                @else
                                    <tr class="border-bottom">
                                        <td class="text-muted ps-0">Content Payload</td>
                                        <td class="text-end text-truncate pe-0" style="max-width: 200px;" title="{{ $qrCode->static_payload }}">{{ $qrCode->static_payload }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td class="text-muted ps-0">Error Correction</td>
                                    <td class="text-end fw-semibold text-dark pe-0">
                                        Level {{ $qrCode->design?->error_correction ?? 'M' }}
                                        @if($qrCode->design?->logo_path)
                                            <span class="text-muted fs-9">(Upgraded to H for logo)</span>
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Settings & Controls (7 Cols) -->
        <div class="col-lg-7">
            <!-- TAB 1: Single File Export -->
            <div x-show="activeTab === 'single'" class="card border shadow-sm rounded-4 bg-white p-4">
                <div class="mb-4">
                    <h5 class="fw-bold text-dark mb-1">Single Format Export</h5>
                    <p class="text-secondary small mb-0">Select your preferred image or document format, adjust pixel dimensions, and download immediately.</p>
                </div>

                <!-- Format Selection Grid -->
                <div class="mb-4">
                    <label class="form-label small fw-bold text-dark text-uppercase fs-9 mb-2">1. Choose Format</label>
                    <div class="row g-2">
                        <div class="col-6 col-sm-3">
                            <button type="button" @click="format = 'png'"
                                    :class="format === 'png' ? 'btn-primary border-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 p-3 text-start rounded-3 transition-all d-flex flex-column justify-content-between h-100">
                                <div class="d-flex align-items-center justify-content-between w-100 mb-2">
                                    <span class="fw-bold fs-7">PNG</span>
                                    <span class="badge bg-success-subtle text-success fs-9 rounded-pill">Raster</span>
                                </div>
                                <span class="fs-9 opacity-75">Transparent background, High-Res</span>
                            </button>
                        </div>
                        <div class="col-6 col-sm-3">
                            <button type="button" @click="format = 'svg'"
                                    :class="format === 'svg' ? 'btn-primary border-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 p-3 text-start rounded-3 transition-all d-flex flex-column justify-content-between h-100">
                                <div class="d-flex align-items-center justify-content-between w-100 mb-2">
                                    <span class="fw-bold fs-7">SVG</span>
                                    <span class="badge bg-info-subtle text-info fs-9 rounded-pill">Vector</span>
                                </div>
                                <span class="fs-9 opacity-75">Infinitely scalable, crisp vector</span>
                            </button>
                        </div>
                        <div class="col-6 col-sm-3">
                            <button type="button" @click="format = 'jpg'"
                                    :class="format === 'jpg' ? 'btn-primary border-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 p-3 text-start rounded-3 transition-all d-flex flex-column justify-content-between h-100">
                                <div class="d-flex align-items-center justify-content-between w-100 mb-2">
                                    <span class="fw-bold fs-7">JPG</span>
                                    <span class="badge bg-warning-subtle text-warning fs-9 rounded-pill">Photo</span>
                                </div>
                                <span class="fs-9 opacity-75">Universal photo format, solid bg</span>
                            </button>
                        </div>
                        <div class="col-6 col-sm-3">
                            <button type="button" @click="format = 'pdf'"
                                    :class="format === 'pdf' ? 'btn-primary border-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 p-3 text-start rounded-3 transition-all d-flex flex-column justify-content-between h-100">
                                <div class="d-flex align-items-center justify-content-between w-100 mb-2">
                                    <span class="fw-bold fs-7">PDF</span>
                                    <span class="badge bg-danger-subtle text-danger fs-9 rounded-pill">Doc</span>
                                </div>
                                <span class="fs-9 opacity-75">Single printable specification card</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Dimension Presets (for PNG/JPG) -->
                <div x-show="format === 'png' || format === 'jpg'" class="mb-4">
                    <label class="form-label small fw-bold text-dark text-uppercase fs-9 mb-2">2. Pixel Resolution Preset</label>
                    <div class="row g-2 mb-3">
                        <div class="col-6 col-sm-3">
                            <button type="button" @click="size = 'small'"
                                    :class="size === 'small' ? 'btn-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 py-2.5 px-2 text-center rounded-3">
                                <div class="fw-bold small">Small</div>
                                <div class="fs-9 opacity-75">300 × 300 px</div>
                            </button>
                        </div>
                        <div class="col-6 col-sm-3">
                            <button type="button" @click="size = 'medium'"
                                    :class="size === 'medium' ? 'btn-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 py-2.5 px-2 text-center rounded-3">
                                <div class="fw-bold small">Medium</div>
                                <div class="fs-9 opacity-75">600 × 600 px</div>
                            </button>
                        </div>
                        <div class="col-6 col-sm-3">
                            <button type="button" @click="size = 'large'"
                                    :class="size === 'large' ? 'btn-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 py-2.5 px-2 text-center rounded-3">
                                <div class="fw-bold small">Large</div>
                                <div class="fs-9 opacity-75">1200 × 1200 px</div>
                            </button>
                        </div>
                        <div class="col-6 col-sm-3">
                            <button type="button" @click="size = 'print'"
                                    :class="size === 'print' ? 'btn-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 py-2.5 px-2 text-center rounded-3">
                                <div class="fw-bold small">Print Ultra</div>
                                <div class="fs-9 opacity-75">2400 px (300 DPI)</div>
                            </button>
                        </div>
                    </div>

                    <!-- Custom Size Slider -->
                    <div class="p-3 bg-light rounded-3 border d-flex align-items-center gap-3">
                        <label class="small fw-semibold text-secondary mb-0 flex-shrink-0">Custom Size:</label>
                        <input type="range" class="form-range flex-grow-1" min="100" max="3000" step="50" x-model="customSize" @input="size = 'custom'">
                        <span class="badge bg-white border text-dark font-monospace px-2.5 py-1.5 flex-shrink-0" x-text="`${customSize}px`"></span>
                    </div>
                </div>

                <!-- Export Modifiers -->
                <div class="mb-4">
                    <label class="form-label small fw-bold text-dark text-uppercase fs-9 mb-2">3. Design Options</label>
                    <div class="row g-2">
                        <div class="col-sm-4">
                            <div class="form-check p-3 border rounded-3 bg-light h-100" :class="{'opacity-50': format !== 'png'}">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="checkTransparent" x-model="transparent" :disabled="format !== 'png'">
                                <label class="form-check-label small fw-semibold text-dark" for="checkTransparent">
                                    Transparent BG
                                    <span class="d-block text-muted fs-9 fw-normal">PNG only, removes background</span>
                                </label>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-check p-3 border rounded-3 bg-light h-100">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="checkLogo" x-model="withLogo">
                                <label class="form-check-label small fw-semibold text-dark" for="checkLogo">
                                    Include Logo
                                    <span class="d-block text-muted fs-9 fw-normal">If center logo is configured</span>
                                </label>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-check p-3 border rounded-3 bg-light h-100">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="checkFrame" x-model="withFrame">
                                <label class="form-check-label small fw-semibold text-dark" for="checkFrame">
                                    Include Frame
                                    <span class="d-block text-muted fs-9 fw-normal">Call-to-action banner</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                    <div class="small text-muted">
                        Selected: <strong class="text-dark text-uppercase" x-text="format"></strong>
                        <span x-show="format === 'png' || format === 'jpg'" x-text="` (${size === 'custom' ? customSize : size}px)`"></span>
                    </div>

                    <a :href="downloadUrl" class="btn btn-primary px-4 py-2.5 shadow-sm d-inline-flex align-items-center gap-2 rounded-3">
                        <i class="bi bi-download"></i>
                        <span>Download <span class="text-uppercase" x-text="format"></span> File</span>
                    </a>
                </div>
            </div>

            <!-- TAB 2: Multi-QR Print Sheet Studio -->
            <div x-show="activeTab === 'sheet'" class="card border shadow-sm rounded-4 bg-white p-4">
                <div class="mb-4">
                    <h5 class="fw-bold text-dark mb-1">Multi-QR Print Sheet Builder</h5>
                    <p class="text-secondary small mb-0">Generate print-ready A4 or US Letter PDF sticker sheets, product cards, or badges with customizable cut lines.</p>
                </div>

                <!-- Step 1: Paper Format & Orientation -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label small fw-bold text-dark text-uppercase fs-9 mb-1">Paper Size</label>
                        <select class="form-select form-select-sm" x-model="paperSize">
                            <option value="a4">A4 (210 × 297 mm)</option>
                            <option value="letter">US Letter (8.5 × 11 in)</option>
                            <option value="a5">A5 (148 × 210 mm)</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-bold text-dark text-uppercase fs-9 mb-1">Orientation</label>
                        <select class="form-select form-select-sm" x-model="orientation">
                            <option value="portrait">Portrait</option>
                            <option value="landscape">Landscape</option>
                        </select>
                    </div>
                </div>

                <!-- Step 2: Grid Density -->
                <div class="mb-4">
                    <label class="form-label small fw-bold text-dark text-uppercase fs-9 mb-2">Grid Density & Layout</label>
                    <div class="row g-2">
                        <div class="col-6 col-sm">
                            <button type="button" @click="grid = '1x1'; copies = 1;"
                                    :class="grid === '1x1' ? 'btn-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 py-2.5 px-2 text-center rounded-3">
                                <div class="fw-bold small">1 × 1</div>
                                <div class="fs-9 opacity-75">Poster / Stand</div>
                            </button>
                        </div>
                        <div class="col-6 col-sm">
                            <button type="button" @click="grid = '2x2'; copies = 4;"
                                    :class="grid === '2x2' ? 'btn-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 py-2.5 px-2 text-center rounded-3">
                                <div class="fw-bold small">2 × 2</div>
                                <div class="fs-9 opacity-75">4 Table Cards</div>
                            </button>
                        </div>
                        <div class="col-6 col-sm">
                            <button type="button" @click="grid = '2x3'; copies = 6;"
                                    :class="grid === '2x3' ? 'btn-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 py-2.5 px-2 text-center rounded-3">
                                <div class="fw-bold small">2 × 3</div>
                                <div class="fs-9 opacity-75">6 Badges</div>
                            </button>
                        </div>
                        <div class="col-6 col-sm">
                            <button type="button" @click="grid = '3x4'; copies = 12;"
                                    :class="grid === '3x4' ? 'btn-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 py-2.5 px-2 text-center rounded-3">
                                <div class="fw-bold small">3 × 4</div>
                                <div class="fs-9 opacity-75">12 Stickers</div>
                            </button>
                        </div>
                        <div class="col-6 col-sm">
                            <button type="button" @click="grid = '4x6'; copies = 24;"
                                    :class="grid === '4x6' ? 'btn-primary' : 'btn-outline-light text-dark border'"
                                    class="btn w-100 py-2.5 px-2 text-center rounded-3">
                                <div class="fw-bold small">4 × 6</div>
                                <div class="fs-9 opacity-75">24 Mini Stickers</div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Copies & Margin -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label small fw-bold text-dark text-uppercase fs-9 mb-1">Total Copies to Print</label>
                        <input type="number" min="1" max="96" class="form-control form-control-sm" x-model.number="copies">
                        <small class="text-muted fs-9 d-block mt-1">Automatically splits into multiple pages if needed.</small>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-bold text-dark text-uppercase fs-9 mb-1">Page Margin</label>
                        <select class="form-select form-select-sm" x-model="margin">
                            <option value="compact">Compact (6 mm)</option>
                            <option value="standard">Standard (10 mm)</option>
                            <option value="relaxed">Relaxed (16 mm)</option>
                        </select>
                    </div>
                </div>

                <!-- Step 4: Cut Lines & Labels Checkboxes -->
                <div class="p-3 bg-light rounded-3 border d-flex flex-wrap gap-4 mb-4">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="checkCutLines" x-model="cutLines">
                        <label class="form-check-label small fw-semibold text-dark" for="checkCutLines">
                            Show Dashed Cut Lines
                        </label>
                    </div>
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="checkShowLabel" x-model="showLabel">
                        <label class="form-check-label small fw-semibold text-dark" for="checkShowLabel">
                            Show Title &amp; URL Below Each Code
                        </label>
                    </div>
                </div>

                <!-- Print Actions -->
                <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                    <button type="button" @click="window.open(printSheetUrl, '_blank')" class="btn btn-outline-secondary btn-sm shadow-xs d-inline-flex align-items-center gap-1.5 bg-white">
                        <i class="bi bi-eye"></i>
                        <span>Preview Sheet</span>
                    </button>

                    <a :href="printSheetUrl" class="btn btn-primary px-4 py-2.5 shadow-sm d-inline-flex align-items-center gap-2 rounded-3">
                        <i class="bi bi-printer"></i>
                        <span>Download Print Sheet (PDF)</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
