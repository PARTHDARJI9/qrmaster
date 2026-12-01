<div class="container-fluid px-3 px-lg-4 py-4">
    {{-- Flash Notifications --}}
    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm rounded-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm rounded-3 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Top Header --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="h3 fw-bold text-dark mb-0">Bulk QR Code Studio</h1>
                <span class="badge bg-indigo-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill">
                    Batch Engine
                </span>
            </div>
            <p class="text-muted small mb-0 mt-1">
                Generate multiple dynamic or static QR codes from CSV or pasted lists, apply shared design styles, and export as a ZIP archive.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('qr.library') }}" class="btn btn-outline-secondary btn-sm shadow-sm">
                <i class="bi bi-grid-fill me-1"></i> QR Library
            </a>
            <a href="{{ route('qr.create') }}" class="btn btn-outline-primary btn-sm shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> Single QR Studio
            </a>
        </div>
    </div>

    @if ($isCompleted)
        {{-- Step 3: Success & ZIP Download --}}
        <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-4 bg-white mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mx-auto mb-3" style="width: 80px; height: 80px;">
                <i class="bi bi-check-circle-fill fs-1"></i>
            </div>
            <h3 class="h4 fw-bold text-dark mb-1">Batch Generation Complete!</h3>
            <p class="text-muted small mx-auto mb-4" style="max-width: 500px;">
                Successfully generated and saved <strong>{{ $generatedCount }} QR codes</strong> into your personal QR Library. All high-resolution vector SVGs and an index CSV manifest are packaged in a ZIP archive.
            </p>

            <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap mb-4">
                @if ($zipFilename)
                    <a href="{{ route('qr.bulk.download-zip', ['filename' => $zipFilename]) }}" class="btn btn-primary px-4 py-2 shadow-sm d-inline-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-zip-fill fs-5"></i>
                        <span class="fw-semibold">Download ZIP Package</span>
                    </a>
                @endif
                <a href="{{ route('qr.library') }}" class="btn btn-outline-secondary px-4 py-2 shadow-sm">
                    View in QR Library
                </a>
                <button type="button" wire:click="resetBatch" class="btn btn-light px-3 py-2 border shadow-xs">
                    Create Another Batch
                </button>
            </div>
        </div>
    @elseif ($isParsed)
        {{-- Step 2: Validation & Review Table --}}
        <div class="card border shadow-sm rounded-4 bg-white mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-0">Batch Review &amp; Validation</h5>
                    <small class="text-muted">Inspect parsed entries before database creation</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                        {{ $validCount }} Valid
                    </span>
                    @if ($invalidCount > 0)
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1">
                            {{ $invalidCount }} Errors
                        </span>
                    @endif
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 fs-8">
                    <thead class="table-light text-uppercase text-muted">
                        <tr>
                            <th style="width: 50px;" class="ps-4">#</th>
                            <th>Name</th>
                            <th>Target URL / Payload</th>
                            <th>Mode</th>
                            <th>Validation Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($parsedItems as $item)
                            <tr class="{{ ! $item['is_valid'] ? 'table-danger-subtle' : '' }}">
                                <td class="ps-4 text-muted">{{ $item['index'] }}</td>
                                <td class="fw-bold text-dark">{{ $item['name'] }}</td>
                                <td class="font-monospace text-truncate" style="max-width: 320px;" title="{{ $item['payload'] }}">
                                    {{ $item['payload'] }}
                                </td>
                                <td>
                                    <span class="badge {{ $item['mode'] === 'dynamic' ? 'bg-primary' : 'bg-secondary' }} rounded-pill">
                                        {{ ucfirst($item['mode']) }}
                                    </span>
                                </td>
                                <td>
                                    @if ($item['is_valid'])
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-check-circle me-1"></i> Valid
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" title="{{ $item['error'] }}">
                                            <i class="bi bi-exclamation-circle me-1"></i> {{ $item['error'] }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-light border-top py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <button type="button" wire:click="resetBatch" class="btn btn-light btn-sm border shadow-xs">
                    &larr; Back to Input
                </button>
                <div class="d-flex align-items-center gap-2">
                    <button type="button"
                            wire:click="generate"
                            wire:loading.attr="disabled"
                            class="btn btn-primary btn-sm px-4 shadow-sm"
                            {{ $validCount === 0 ? 'disabled' : '' }}>
                        <span wire:loading.remove>Generate {{ $validCount }} QR Codes &amp; Package ZIP</span>
                        <span wire:loading>
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span> Generating Batch...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    @else
        {{-- Step 1: Input & Batch Configuration Form --}}
        <div class="row g-4">
            {{-- Left Column: Data Input --}}
            <div class="col-12 col-lg-7">
                <div class="card border shadow-sm rounded-4 bg-white p-4 h-100">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">1. Enter Data</h5>
                            <small class="text-muted fs-8">Add URLs or names &amp; destinations in bulk</small>
                        </div>
                        <div class="btn-group btn-group-sm bg-light p-1 rounded-pill border" role="group">
                            <button type="button" wire:click="$set('inputMethod', 'text')" class="btn btn-xs px-3 {{ $inputMethod === 'text' ? 'btn-primary shadow-xs' : 'btn-light border-0 text-secondary' }}">
                                <i class="bi bi-textarea-t me-1"></i>Paste Text
                            </button>
                            <button type="button" wire:click="$set('inputMethod', 'csv')" class="btn btn-xs px-3 {{ $inputMethod === 'csv' ? 'btn-primary shadow-xs' : 'btn-light border-0 text-secondary' }}">
                                <i class="bi bi-filetype-csv me-1"></i>Upload CSV
                            </button>
                        </div>
                    </div>

                    @if ($inputMethod === 'text')
                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <label for="bulkTextInput" class="form-label small fw-semibold text-secondary mb-0">
                                    Format: <code class="bg-light px-1.5 py-0.5 rounded">Name, Destination URL</code> (one per line)
                                </label>
                                <button type="button" wire:click="loadSampleData" class="btn btn-xs btn-outline-primary">
                                    <i class="bi bi-magic me-1"></i>Load Sample Data
                                </button>
                            </div>
                            <textarea id="bulkTextInput"
                                      wire:model="rawText"
                                      rows="10"
                                      class="form-control font-monospace fs-8"
                                      style="border-radius: 16px;"
                                      placeholder="Summer Promo 1, https://mysite.com/summer-1&#10;Summer Promo 2, https://mysite.com/summer-2"></textarea>
                            <small class="text-muted fs-8 mt-2 d-block">
                                <i class="bi bi-info-circle text-primary me-1"></i>If you only provide a URL per line, names will be auto-generated.
                            </small>
                        </div>
                    @else
                        <div class="mb-3 p-4 bg-light rounded-4 border border-dashed text-center">
                            <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-circle shadow-xs p-3 mb-2" style="width: 56px; height: 56px;">
                                <i class="bi bi-filetype-csv text-primary fs-3"></i>
                            </div>
                            <label for="bulkCsvInput" class="form-label fw-bold text-dark d-block mb-1">Upload CSV File</label>
                            <p class="text-muted fs-8 mb-3">
                                Accepted header: <code>name,payload,mode</code> (Max 5MB)
                            </p>
                            <input type="file" id="bulkCsvInput" wire:model="csvFile" class="form-control mx-auto" style="max-width: 380px;" accept=".csv,text/csv,text/plain">
                            <div wire:loading wire:target="csvFile" class="text-primary small mt-2">
                                <span class="spinner-border spinner-border-sm me-1"></span> Uploading CSV...
                            </div>
                        </div>
                    @endif

                    <div class="mt-auto pt-3 border-top d-flex justify-content-end">
                        <button type="button"
                                wire:click="parse"
                                wire:loading.attr="disabled"
                                class="btn btn-primary px-4 py-2 shadow-sm">
                            <span wire:loading.remove>Parse &amp; Review Batch &rarr;</span>
                            <span wire:loading>
                                <span class="spinner-border spinner-border-sm me-1"></span> Parsing...
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Right Column: Shared Batch Configuration --}}
            <div class="col-12 col-lg-5">
                <div class="card border shadow-sm rounded-4 bg-white p-4 h-100">
                    <div class="mb-3">
                        <h5 class="fw-bold text-dark mb-0">2. Batch Defaults</h5>
                        <small class="text-muted fs-8">Configure shared tracking mode, folder &amp; design</small>
                    </div>

                    {{-- QR Mode Default --}}
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Default QR Mode</label>
                        <select wire:model="defaultMode" class="form-select form-select-sm">
                            <option value="dynamic">Dynamic (Recommended &middot; Editable destination &amp; Scan analytics)</option>
                            <option value="static">Static (Embedded directly &middot; No redirect)</option>
                        </select>
                    </div>

                    {{-- Target Organization Folder --}}
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Assign to Folder</label>
                        <select wire:model="targetFolderId" class="form-select form-select-sm">
                            <option value="">Root (No Folder)</option>
                            @foreach ($folders as $f)
                                <option value="{{ $f->id }}">{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Target Category --}}
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Assign Category</label>
                        <select wire:model="targetCategoryId" class="form-select form-select-sm">
                            <option value="">None (Uncategorized)</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Shared Uniform Design --}}
                    <div class="border-top pt-3 mt-3">
                        <h6 class="fw-bold text-dark fs-8 text-uppercase mb-2">Uniform Batch Design</h6>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fs-9 fw-semibold text-muted mb-1">Foreground</label>
                                <div class="d-flex align-items-center gap-1">
                                    <input type="color" wire:model.live="foregroundColor" class="form-control form-control-color form-control-sm" style="width: 40px;">
                                    <input type="text" wire:model.live="foregroundColor" class="form-control form-control-sm font-monospace fs-9">
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-9 fw-semibold text-muted mb-1">Background</label>
                                <div class="d-flex align-items-center gap-1">
                                    <input type="color" wire:model.live="backgroundColor" class="form-control form-control-color form-control-sm" style="width: 40px;">
                                    <input type="text" wire:model.live="backgroundColor" class="form-control form-control-sm font-monospace fs-9">
                                </div>
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label fs-9 fw-semibold text-muted mb-1">Module Shape</label>
                                <select wire:model="moduleShape" class="form-select form-select-sm fs-9">
                                    @foreach(\App\Services\QR\QRGeneratorService::moduleShapes() as $key => $shape)
                                        <option value="{{ $key }}">{{ $shape['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-9 fw-semibold text-muted mb-1">Eye Shape</label>
                                <select wire:model="eyeShape" class="form-select form-select-sm fs-9">
                                    @foreach(\App\Services\QR\QRGeneratorService::eyeShapes() as $key => $eye)
                                        <option value="{{ $key }}">{{ $eye['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
