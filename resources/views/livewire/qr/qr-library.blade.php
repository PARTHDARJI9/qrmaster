<div class="container-fluid px-3 px-lg-4 py-4" wire:poll.2s>
    {{-- Flash Notifications --}}
    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm rounded-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm rounded-3 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Top Header --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="h3 fw-bold text-dark mb-0">QR Code Library</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill">
                    {{ $stats['total'] }} QR Codes
                </span>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fs-9 d-inline-flex align-items-center gap-1" title="Auto-updates scan counts every 10 seconds">
                    <span class="rounded-circle bg-success d-inline-block" style="width: 6px; height: 6px;"></span>
                    Live Sync
                </span>
            </div>
            <p class="text-muted small mb-0 mt-1">
                Manage, organize, search, customize and track your personal QR codes.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" wire:click="openCreateFolderModal" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5 shadow-sm">
                <i class="bi bi-folder-plus"></i>
                <span>New Folder</span>
            </button>
            <a href="{{ route('qr.create') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1.5 shadow-sm px-3">
                <i class="bi bi-plus-lg"></i>
                <span class="fw-semibold">Create QR</span>
            </a>
            <div class="btn-group btn-group-sm border rounded shadow-sm ms-1" role="group">
                <button type="button" wire:click="setViewMode('grid')" class="btn {{ $viewMode === 'grid' ? 'btn-primary' : 'btn-light' }}" title="Grid View">
                    <i class="bi bi-grid-fill"></i>
                </button>
                <button type="button" wire:click="setViewMode('list')" class="btn {{ $viewMode === 'list' ? 'btn-primary' : 'btn-light' }}" title="List View">
                    <i class="bi bi-list-ul"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Overview Stats Strip --}}
    <div class="row g-2 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 p-3 bg-white cursor-pointer {{ $status === 'all' && !$onlyFavorites ? 'border-primary ring-1' : '' }}"
                 wire:click="$set('status', 'all'); $set('onlyFavorites', false)" role="button">
                <div class="text-muted fs-8 fw-semibold text-uppercase">Total QRs</div>
                <div class="h4 fw-bold text-dark mb-0 mt-1">{{ $stats['total'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 p-3 bg-white cursor-pointer {{ $status === 'active' ? 'border-success' : '' }}"
                 wire:click="$set('status', 'active'); $set('onlyFavorites', false)" role="button">
                <div class="text-success fs-8 fw-semibold text-uppercase">Active</div>
                <div class="h4 fw-bold text-success mb-0 mt-1">{{ $stats['active'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 p-3 bg-white cursor-pointer {{ $mode === 'dynamic' ? 'border-indigo' : '' }}"
                 wire:click="$set('mode', 'dynamic')" role="button">
                <div class="text-primary fs-8 fw-semibold text-uppercase">Dynamic</div>
                <div class="h4 fw-bold text-primary mb-0 mt-1">{{ $stats['dynamic'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 p-3 bg-white cursor-pointer {{ $mode === 'static' ? 'border-secondary' : '' }}"
                 wire:click="$set('mode', 'static')" role="button">
                <div class="text-secondary fs-8 fw-semibold text-uppercase">Static</div>
                <div class="h4 fw-bold text-secondary mb-0 mt-1">{{ $stats['static'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 p-3 bg-white cursor-pointer {{ $onlyFavorites ? 'border-warning' : '' }}"
                 wire:click="$toggle('onlyFavorites')" role="button">
                <div class="text-warning fs-8 fw-semibold text-uppercase">Favorites</div>
                <div class="h4 fw-bold text-warning mb-0 mt-1">{{ $stats['favorites'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 p-3 bg-white cursor-pointer {{ $status === 'trash' ? 'border-danger' : '' }}"
                 wire:click="$set('status', 'trash'); $set('onlyFavorites', false)" role="button">
                <div class="text-danger fs-8 fw-semibold text-uppercase">Trash</div>
                <div class="h4 fw-bold text-danger mb-0 mt-1">{{ $stats['trash'] }}</div>
            </div>
        </div>
    </div>

    {{-- Filter & Search Toolbar --}}
    <div class="card border shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-3">
            <div class="row g-2 align-items-center">
                {{-- Search Bar --}}
                <div class="col-12 col-lg-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text"
                               wire:model.live.debounce.300ms="search"
                               class="form-control border-start-0 ps-0"
                               placeholder="Search QR by name, public ID, target URL...">
                        @if ($search)
                            <button type="button" wire:click="$set('search', '')" class="btn btn-light border-start-0 text-muted">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Mode Filter --}}
                <div class="col-6 col-md-3 col-lg-2">
                    <select wire:model.live="mode" class="form-select form-select-sm">
                        <option value="all">All Modes</option>
                        <option value="dynamic">Dynamic</option>
                        <option value="static">Static</option>
                    </select>
                </div>

                {{-- Status Filter --}}
                <div class="col-6 col-md-3 col-lg-2">
                    <select wire:model.live="status" class="form-select form-select-sm">
                        <option value="all">All Statuses</option>
                        <option value="active">Active</option>
                        <option value="paused">Paused</option>
                        <option value="expired">Expired</option>
                        <option value="archived">Archived</option>
                        <option value="trash">Trash</option>
                    </select>
                </div>

                {{-- Type Filter --}}
                <div class="col-6 col-md-3 col-lg-2">
                    <select wire:model.live="type" class="form-select form-select-sm">
                        <option value="all">All Types</option>
                        <option value="url">Website / URL</option>
                        <option value="text">Plain Text</option>
                        <option value="phone">Phone</option>
                        <option value="sms">SMS</option>
                        <option value="email">Email</option>
                        <option value="vcard">vCard Contact</option>
                        <option value="wifi">Wi-Fi Network</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="location">Location</option>
                        <option value="payment_upi">UPI Payment</option>
                        <option value="pdf">PDF File</option>
                        <option value="image">Image File</option>
                    </select>
                </div>

                {{-- Folder Filter --}}
                <div class="col-6 col-md-3 col-lg-2">
                    <select wire:model.live="folderId" class="form-select form-select-sm">
                        <option value="all">All Folders</option>
                        <option value="none">No Folder (Root)</option>
                        @foreach ($folders as $f)
                            <option value="{{ $f->id }}">{{ $f->name }} ({{ $f->qr_codes_count }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Secondary Filter Row: Sort & Fast Filter Pills --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top">
                <div class="d-flex align-items-center gap-1.5 flex-wrap">
                    <span class="text-muted fs-8 fw-semibold me-1">Fast Filters:</span>
                    <button type="button"
                            wire:click="$toggle('onlyFavorites')"
                            class="btn btn-xs rounded-pill {{ $onlyFavorites ? 'btn-warning text-dark' : 'btn-light border text-muted' }}">
                        <i class="bi {{ $onlyFavorites ? 'bi-star-fill' : 'bi-star' }} me-1"></i>
                        Favorites Only
                    </button>
                    @if ($categoryId !== 'all')
                        <button type="button" wire:click="$set('categoryId', 'all')" class="btn btn-xs btn-primary rounded-pill">
                            Category Filter Active <i class="bi bi-x ms-1"></i>
                        </button>
                    @endif
                    @if ($folderId !== 'all')
                        <button type="button" wire:click="$set('folderId', 'all')" class="btn btn-xs btn-primary rounded-pill">
                            Folder: {{ $folderId === 'none' ? 'Root' : ($folders->firstWhere('id', $folderId)->name ?? $folderId) }} <i class="bi bi-x ms-1"></i>
                        </button>
                    @endif
                    @if ($search || $mode !== 'all' || $status !== 'all' || $type !== 'all' || $folderId !== 'all' || $categoryId !== 'all' || $onlyFavorites)
                        <button type="button"
                                wire:click="$set('search', ''); $set('mode', 'all'); $set('status', 'all'); $set('type', 'all'); $set('folderId', 'all'); $set('categoryId', 'all'); $set('onlyFavorites', false);"
                                class="btn btn-xs btn-link text-decoration-none text-danger">
                            Reset All Filters
                        </button>
                    @endif
                </div>

                {{-- Sort Dropdown --}}
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <label for="sortSelector" class="text-muted fs-8 fw-semibold text-nowrap">Sort By:</label>
                    <select id="sortSelector" wire:model.live="sort" class="form-select form-select-sm" style="width: auto;">
                        <option value="newest">Newest First</option>
                        <option value="oldest">Oldest First</option>
                        <option value="name_asc">Name (A-Z)</option>
                        <option value="name_desc">Name (Z-A)</option>
                        <option value="most_scanned">Most Scanned</option>
                        <option value="least_scanned">Least Scanned</option>
                        <option value="updated">Recently Updated</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Bulk Action Bar (Visible when items selected) --}}
    @if (count($selected) > 0)
        <div class="card border border-primary bg-primary-subtle shadow-sm rounded-3 mb-4">
            <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary rounded-pill px-2.5 py-1">{{ count($selected) }} Selected</span>
                    <button type="button" wire:click="$set('selected', [])" class="btn btn-xs btn-link text-decoration-none text-primary">
                        Deselect All
                    </button>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if ($status !== 'trash')
                        <button type="button" wire:click="bulkFavorite" class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1 shadow-xs">
                            <i class="bi bi-star text-warning"></i>
                            <span>Star</span>
                        </button>
                        <button type="button" wire:click="bulkArchive" class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1 shadow-xs">
                            <i class="bi bi-archive text-secondary"></i>
                            <span>Archive</span>
                        </button>
                        <div class="dropdown d-inline-block">
                            <button class="btn btn-sm btn-light border dropdown-toggle shadow-xs" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-folder me-1 text-primary"></i> Move to Folder
                            </button>
                            <ul class="dropdown-menu shadow">
                                <li><a class="dropdown-item" href="#" wire:click.prevent="bulkMoveToFolder(null)">Root (No Folder)</a></li>
                                <li><hr class="dropdown-divider"></li>
                                @foreach ($folders as $f)
                                    <li><a class="dropdown-item" href="#" wire:click.prevent="bulkMoveToFolder({{ $f->id }})">{{ $f->name }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" wire:click="bulkTrash" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1 shadow-xs">
                            <i class="bi bi-trash"></i>
                            <span>Move to Trash</span>
                        </button>
                    @else
                        <button type="button" wire:click="bulkRestore" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1 shadow-xs">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            <span>Restore Selected</span>
                        </button>
                        <button type="button" wire:click="bulkForceDelete" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1 shadow-xs"
                                onclick="return confirm('Permanently delete selected QR codes? This action CANNOT be undone.')">
                            <i class="bi bi-x-octagon"></i>
                            <span>Permanent Delete</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Main QR Codes Listing --}}
    @if ($qrCodes->isEmpty())
        <div class="card border shadow-sm rounded-4 text-center py-5 px-3 bg-white">
            <div class="d-inline-flex align-items-center justify-content-center bg-light text-muted rounded-circle mx-auto mb-3" style="width: 72px; height: 72px;">
                <i class="bi bi-qr-code fs-1"></i>
            </div>
            <h4 class="h5 fw-bold text-dark">No QR codes found</h4>
            <p class="text-muted small mx-auto" style="max-width: 420px;">
                @if ($status === 'trash')
                    Your trash bin is currently empty. Deleted QR codes will appear here before permanent purge.
                @elseif ($search || $mode !== 'all' || $status !== 'all' || $type !== 'all' || $onlyFavorites)
                    No QR codes matched your current filter criteria. Try adjusting or clearing filters.
                @else
                    You have not generated any QR codes yet. Start crafting your first custom QR code in seconds.
                @endif
            </p>
            @if ($status !== 'trash')
                <div>
                    <a href="{{ route('qr.create') }}" class="btn btn-primary btn-sm px-3 shadow-sm">
                        <i class="bi bi-plus-lg me-1"></i> Create First QR
                    </a>
                </div>
            @endif
        </div>
    @else
        {{-- View Selection: Grid or List --}}
        @if ($viewMode === 'grid')
            {{-- Grid View Cards --}}
            <div class="row g-3">
                @foreach ($qrCodes as $qr)
                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3" wire:key="grid-qr-{{ $qr->id }}">
                        <div class="card h-100 border shadow-sm rounded-3 bg-white position-relative hover-shadow-lg transition-all overflow-hidden {{ in_array($qr->id, $selected) ? 'border-primary ring-2' : '' }}">
                            {{-- Top Action Strip --}}
                            <div class="p-2.5 pb-0 d-flex align-items-center justify-content-between">
                                <div class="form-check m-0">
                                    <input class="form-check-input" type="checkbox" value="{{ $qr->id }}" wire:model.live="selected" id="chk-{{ $qr->id }}">
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button"
                                            wire:click="toggleFavorite({{ $qr->id }})"
                                            class="btn btn-sm btn-icon border-0 p-1 text-muted hover-warning"
                                            title="{{ $qr->is_favorite ? 'Remove favorite' : 'Mark as favorite' }}">
                                        <i class="bi {{ $qr->is_favorite ? 'bi-star-fill text-warning' : 'bi-star' }} fs-6"></i>
                                    </button>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-icon border-0 p-1 text-muted" type="button" data-bs-toggle="dropdown">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-1">
                                            @if ($qr->trashed())
                                                <li><button class="dropdown-item text-success" wire:click="restore({{ $qr->id }})"><i class="bi bi-arrow-counterclockwise me-2"></i> Restore</button></li>
                                                <li><button class="dropdown-item text-danger" wire:click="forceDelete({{ $qr->id }})" onclick="return confirm('Permanently delete this QR code?')"><i class="bi bi-trash3 me-2"></i> Permanent Delete</button></li>
                                            @else
                                                <li><a class="dropdown-item" href="{{ route('qr.analytics.show', $qr->id) }}"><i class="bi bi-graph-up me-2 text-primary"></i> View Analytics</a></li>
                                                <li><a class="dropdown-item" href="{{ route('qr.edit', $qr->id) }}"><i class="bi bi-sliders me-2 text-indigo"></i> Edit Design &amp; Content</a></li>
                                                <li><button class="dropdown-item" wire:click="startEditDestination({{ $qr->id }})"><i class="bi bi-link-45deg me-2"></i> Quick Edit QR</button></li>
                                                <li><button class="dropdown-item" wire:click="startRename({{ $qr->id }})"><i class="bi bi-pencil me-2"></i> Rename</button></li>
                                                <li><button class="dropdown-item" wire:click="duplicate({{ $qr->id }})"><i class="bi bi-copy me-2"></i> Duplicate</button></li>
                                                <li><button class="dropdown-item" wire:click="openMoveModal({{ $qr->id }})"><i class="bi bi-folder me-2"></i> Move to Folder</button></li>
                                                <li><hr class="dropdown-divider my-1"></li>
                                                @if ($qr->status === 'active')
                                                    <li><button class="dropdown-item text-warning" wire:click="changeStatus({{ $qr->id }}, 'paused')"><i class="bi bi-pause-circle me-2"></i> Pause</button></li>
                                                @elseif ($qr->status === 'paused')
                                                    <li><button class="dropdown-item text-success" wire:click="changeStatus({{ $qr->id }}, 'active')"><i class="bi bi-play-circle me-2"></i> Resume</button></li>
                                                @endif
                                                @if ($qr->status !== 'archived')
                                                    <li><button class="dropdown-item text-secondary" wire:click="changeStatus({{ $qr->id }}, 'archived')"><i class="bi bi-archive me-2"></i> Archive</button></li>
                                                @endif
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li><button class="dropdown-item text-danger" wire:click="trash({{ $qr->id }})"><i class="bi bi-trash me-2"></i> Move to Trash</button></li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            {{-- QR Code Thumbnail Container --}}
                            <div class="px-3 pt-2 pb-3 text-center bg-light border-top border-bottom my-2">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="badge {{ $qr->isDynamic() ? 'bg-primary' : 'bg-secondary' }} rounded-pill px-2 py-0.5 fs-9">
                                        {{ ucfirst($qr->mode) }}
                                    </span>
                                    @if ($qr->status === 'active')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5 fs-9">Active</span>
                                    @elseif ($qr->status === 'paused')
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-0.5 fs-9">Paused</span>
                                    @elseif ($qr->status === 'archived')
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-0.5 fs-9">Archived</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0.5 fs-9">{{ ucfirst($qr->status) }}</span>
                                    @endif
                                </div>

                                @if (isset($thumbnails[$qr->id]) && $thumbnails[$qr->id])
                                    <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-3 shadow-xs border p-2">
                                        <img src="{{ $thumbnails[$qr->id] }}"
                                             alt="{{ $qr->name }}"
                                             class="img-fluid"
                                             style="max-width: 146px; max-height: 146px; object-fit: contain;"
                                             loading="lazy">
                                    </div>
                                @else
                                    <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-3 border p-4 text-muted">
                                        <i class="bi bi-qr-code fs-1"></i>
                                    </div>
                                @endif
                            </div>

                            {{-- Card Details --}}
                            <div class="card-body p-3 pt-1 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap mb-1.5">
                                        <span class="badge bg-light text-dark border fs-9 text-uppercase">{{ $qr->type }}</span>
                                        @if ($qr->folder)
                                            <span class="badge bg-info-subtle text-info border border-info-subtle fs-9">
                                                <i class="bi bi-folder-fill me-0.5"></i> {{ $qr->folder->name }}
                                            </span>
                                        @endif
                                    </div>

                                    <h6 class="fw-bold text-dark text-truncate mb-1" title="{{ $qr->name }}">
                                        {{ $qr->name }}
                                    </h6>

                                    <div class="text-muted fs-8 text-truncate mb-2">
                                        @if ($qr->isDynamic())
                                            <span class="text-primary fw-medium font-monospace">/r/{{ $qr->public_id }}</span>
                                            <span class="text-muted mx-1">&rarr;</span>
                                            <span title="{{ $qr->destination_url }}">{{ $qr->destination_url }}</span>
                                        @else
                                            <span class="text-muted" title="{{ $qr->content_payload }}">{{ Str::limit($qr->content_payload ?? 'Static payload', 40) }}</span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Card Footer: Clean Scans Bar + Balanced Action Pills --}}
                                <div class="pt-2.5 border-top mt-2">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <a href="{{ route('qr.analytics.show', $qr->id) }}" class="text-decoration-none d-inline-flex align-items-center gap-1.5 fs-8 text-dark" title="View Scan Analytics">
                                            <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                                <i class="bi bi-bar-chart-fill" style="font-size: 0.72rem;"></i>
                                            </span>
                                            <span class="fw-bold font-monospace">{{ number_format($qr->scan_count) }}</span>
                                            <span class="text-muted">scans</span>
                                        </a>
                                        <a href="{{ route('qr.analytics.show', $qr->id) }}" class="text-primary text-decoration-none fs-9 fw-bold">
                                            Stats &rarr;
                                        </a>
                                    </div>

                                    <div class="d-flex align-items-center gap-1.5">
                                        <button type="button"
                                                wire:click="startEditDestination({{ $qr->id }})"
                                                class="btn btn-light border btn-xs flex-fill shadow-xs d-inline-flex align-items-center justify-content-center gap-1"
                                                title="Edit QR Title, Mode or URL">
                                            <i class="bi bi-pencil text-primary"></i>
                                            <span>Edit</span>
                                        </button>
                                        <a href="{{ route('qr.export.show', $qr) }}"
                                           class="btn btn-outline-primary btn-xs flex-fill shadow-xs d-inline-flex align-items-center justify-content-center gap-1"
                                           title="Export Center (PNG, SVG, JPG, Print Sheet)">
                                            <i class="bi bi-printer"></i>
                                            <span>Export</span>
                                        </a>
                                        <a href="{{ route('qr.download.file', [$qr, 'svg']) }}"
                                           class="btn btn-primary btn-xs shadow-xs d-inline-flex align-items-center justify-content-center px-2.5"
                                           title="Download Vector SVG">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            {{-- List View Table --}}
            <div class="card border shadow-sm rounded-3 bg-white overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light fs-8 text-uppercase text-muted border-bottom">
                            <tr>
                                <th style="width: 40px;" class="ps-3">
                                    <input class="form-check-input" type="checkbox" wire:model.live="selectAll" id="selectAllHeader">
                                </th>
                                <th style="width: 40px;"></th>
                                <th style="width: 60px;">QR</th>
                                <th>Name &amp; Target</th>
                                <th>Type &amp; Mode</th>
                                <th>Status</th>
                                <th class="text-center">Scans</th>
                                <th>Created</th>
                                <th class="text-end pe-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($qrCodes as $qr)
                                <tr wire:key="list-qr-{{ $qr->id }}" class="{{ in_array($qr->id, $selected) ? 'table-primary-subtle' : '' }}">
                                    <td class="ps-3">
                                        <input class="form-check-input" type="checkbox" value="{{ $qr->id }}" wire:model.live="selected">
                                    </td>
                                    <td>
                                        <button type="button" wire:click="toggleFavorite({{ $qr->id }})" class="btn btn-sm btn-icon border-0 p-0 text-muted">
                                            <i class="bi {{ $qr->is_favorite ? 'bi-star-fill text-warning' : 'bi-star' }}"></i>
                                        </button>
                                    </td>
                                    <td>
                                        @if (isset($thumbnails[$qr->id]) && $thumbnails[$qr->id])
                                            <img src="{{ $thumbnails[$qr->id] }}" alt="" class="rounded border p-0.5 bg-white shadow-xs" style="width: 44px; height: 44px;">
                                        @else
                                            <div class="bg-light rounded p-2 text-center" style="width: 44px; height: 44px;"><i class="bi bi-qr-code"></i></div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 260px;" title="{{ $qr->name }}">
                                            {{ $qr->name }}
                                        </div>
                                        <div class="fs-8 text-muted text-truncate" style="max-width: 260px;">
                                            @if ($qr->isDynamic())
                                                <span class="text-primary font-monospace">/r/{{ $qr->public_id }}</span>
                                                <span class="mx-1">&rarr;</span>
                                                <span title="{{ $qr->destination_url }}">{{ $qr->destination_url }}</span>
                                            @else
                                                <span title="{{ $qr->content_payload }}">{{ Str::limit($qr->content_payload ?? 'Static payload', 40) }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <span class="badge bg-light text-dark border fs-9 text-uppercase">{{ $qr->type }}</span>
                                            <span class="badge {{ $qr->isDynamic() ? 'bg-primary' : 'bg-secondary' }} rounded-pill fs-9">
                                                {{ ucfirst($qr->mode) }}
                                            </span>
                                        </div>
                                        @if ($qr->folder)
                                            <div class="fs-9 text-muted mt-0.5">
                                                <i class="bi bi-folder text-primary"></i> {{ $qr->folder->name }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($qr->status === 'active')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Active</span>
                                        @elseif ($qr->status === 'paused')
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill">Paused</span>
                                        @elseif ($qr->status === 'archived')
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill">Archived</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">{{ ucfirst($qr->status) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold text-dark">{{ number_format($qr->scan_count) }}</span>
                                    </td>
                                    <td>
                                        <div class="fs-8 text-dark">{{ $qr->created_at->format('M d, Y') }}</div>
                                        <div class="fs-9 text-muted">{{ $qr->created_at->diffForHumans() }}</div>
                                    </td>
                                    <td class="text-end pe-3">
                                        <div class="d-inline-flex align-items-center gap-1.5">
                                            <button type="button" wire:click="startEditDestination({{ $qr->id }})" class="btn btn-light border btn-xs shadow-xs" title="Edit QR">
                                                <i class="bi bi-pencil text-primary"></i>
                                            </button>
                                            <a href="{{ route('qr.export.show', $qr->id) }}" class="btn btn-outline-primary btn-xs shadow-xs" title="Export &amp; Print">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                            <a href="{{ route('qr.download.file', [$qr, 'svg']) }}" class="btn btn-primary btn-xs shadow-xs" title="Download SVG">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            <div class="dropdown d-inline-block">
                                                <button type="button" class="btn btn-light border btn-xs shadow-xs" data-bs-toggle="dropdown" title="More Actions">
                                                    <i class="bi bi-three-dots-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-1">
                                                @if ($qr->trashed())
                                                    <li><button class="dropdown-item text-success" wire:click="restore({{ $qr->id }})"><i class="bi bi-arrow-counterclockwise me-2"></i> Restore</button></li>
                                                    <li><button class="dropdown-item text-danger" wire:click="forceDelete({{ $qr->id }})" onclick="return confirm('Permanently delete this QR?')"><i class="bi bi-trash3 me-2"></i> Delete Forever</button></li>
                                                @else
                                                    <li><a class="dropdown-item" href="{{ route('qr.export.show', $qr->id) }}"><i class="bi bi-printer me-2 text-indigo"></i> Export & Print Center</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('qr.analytics.show', $qr->id) }}"><i class="bi bi-graph-up me-2 text-primary"></i> View Analytics</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('qr.edit', $qr->id) }}"><i class="bi bi-sliders me-2 text-indigo"></i> Edit Design &amp; Content</a></li>
                                                    <li><button class="dropdown-item" wire:click="startEditDestination({{ $qr->id }})"><i class="bi bi-link-45deg me-2"></i> Quick Edit QR</button></li>
                                                    <li><button class="dropdown-item" wire:click="startRename({{ $qr->id }})"><i class="bi bi-pencil me-2"></i> Rename</button></li>
                                                    <li><button class="dropdown-item" wire:click="duplicate({{ $qr->id }})"><i class="bi bi-copy me-2"></i> Duplicate</button></li>
                                                    <li><button class="dropdown-item" wire:click="openMoveModal({{ $qr->id }})"><i class="bi bi-folder me-2"></i> Move to Folder</button></li>
                                                    <li><hr class="dropdown-divider my-1"></li>
                                                    <li><button class="dropdown-item text-danger" wire:click="trash({{ $qr->id }})"><i class="bi bi-trash me-2"></i> Move to Trash</button></li>
                                                @endif
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Pagination Strip --}}
        <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="text-muted fs-8">
                Showing {{ $qrCodes->firstItem() }} to {{ $qrCodes->lastItem() }} of {{ $qrCodes->total() }} results
            </div>
            <div>
                {{ $qrCodes->links() }}
            </div>
        </div>
    @endif

    {{-- Quick Rename Modal --}}
    @if ($renamingId)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold">Rename QR Code</h5>
                        <button type="button" class="btn-close" wire:click="cancelRename"></button>
                    </div>
                    <form wire:submit.prevent="saveRename">
                        <div class="modal-body p-4">
                            <label for="newNameInput" class="form-label small fw-semibold text-muted">QR Code Name</label>
                            <input type="text"
                                   id="newNameInput"
                                   wire:model="newName"
                                   class="form-control @error('newName') is-invalid @enderror"
                                   placeholder="e.g. Summer Promo, Office Wi-Fi"
                                   autofocus>
                            @error('newName')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="modal-footer border-top px-4 py-2.5 bg-light">
                            <button type="button" class="btn btn-light btn-sm" wire:click="cancelRename">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Quick Edit QR Modal --}}
    @if ($editingDestinationId)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15,23,42,0.55); backdrop-filter: blur(3px);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit QR Code</h5>
                        <button type="button" class="btn-close" wire:click="cancelEditDestination"></button>
                    </div>
                    <form wire:submit.prevent="saveDestination">
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label for="editNameInput" class="form-label small fw-semibold text-dark">QR Title / Name</label>
                                <input type="text"
                                       id="editNameInput"
                                       wire:model="editName"
                                       class="form-control @error('editName') is-invalid @enderror"
                                       placeholder="My QR Code">
                                @error('editName')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <label for="editModeSelect" class="form-label small fw-semibold text-dark">Tracking Mode</label>
                                    <select id="editModeSelect" wire:model="editMode" class="form-select">
                                        <option value="dynamic">Dynamic (Tracks Scans)</option>
                                        <option value="static">Static (Direct Payload)</option>
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label for="editStatusSelect" class="form-label small fw-semibold text-dark">Status</label>
                                    <select id="editStatusSelect" wire:model="editStatus" class="form-select">
                                        <option value="active">Active</option>
                                        <option value="paused">Paused</option>
                                        <option value="archived">Archived</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="newDestInput" class="form-label small fw-semibold text-dark">Destination URL / Content</label>
                                <input type="text"
                                       id="newDestInput"
                                       wire:model="newDestinationUrl"
                                       class="form-control @error('newDestinationUrl') is-invalid @enderror"
                                       placeholder="https://example.com/target-page"
                                       autofocus>
                                @error('newDestinationUrl')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted fs-9 d-block mt-1">
                                    For Dynamic QRs, changes take effect immediately without changing the printed QR image.
                                </small>
                            </div>

                            <div class="p-2.5 rounded-3 bg-light border d-flex align-items-center justify-content-between">
                                <small class="text-muted fs-8">Want to change colors, shapes, logo or frame?</small>
                                <a href="{{ route('qr.edit', $editingDestinationId) }}" class="btn btn-xs btn-outline-primary">
                                    <i class="bi bi-palette me-1"></i>Full Studio Editor
                                </a>
                            </div>
                        </div>
                        <div class="modal-footer border-top px-4 py-2.5 bg-light">
                            <button type="button" class="btn btn-light btn-sm" wire:click="cancelEditDestination">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Move to Folder Modal --}}
    @if ($movingId)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold">Move to Folder</h5>
                        <button type="button" class="btn-close" wire:click="cancelMoveModal"></button>
                    </div>
                    <form wire:submit.prevent="saveMoveFolder">
                        <div class="modal-body p-4">
                            <label for="targetFolderSelect" class="form-label small fw-semibold text-muted">Select Target Folder</label>
                            <select id="targetFolderSelect" wire:model="targetFolderId" class="form-select">
                                <option value="">Root (No Folder)</option>
                                @foreach ($folders as $f)
                                    <option value="{{ $f->id }}">{{ $f->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="modal-footer border-top px-4 py-2.5 bg-light">
                            <button type="button" class="btn btn-light btn-sm" wire:click="cancelMoveModal">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm">Move QR</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- New Folder Creation Modal --}}
    @if ($folderModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold">Create New Folder</h5>
                        <button type="button" class="btn-close" wire:click="$set('folderModalOpen', false)"></button>
                    </div>
                    <form wire:submit.prevent="createFolder">
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label for="folderNameInput" class="form-label small fw-semibold text-muted">Folder Name</label>
                                <input type="text"
                                       id="folderNameInput"
                                       wire:model="newFolderName"
                                       class="form-control @error('newFolderName') is-invalid @enderror"
                                       placeholder="e.g. Marketing Campaigns, Product Packaging"
                                       autofocus>
                                @error('newFolderName')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="folderColorInput" class="form-label small fw-semibold text-muted">Folder Accent Color</label>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="color" id="folderColorInput" wire:model="newFolderColor" class="form-control form-control-color" style="width: 50px;">
                                    <input type="text" wire:model="newFolderColor" class="form-control font-monospace" style="max-width: 120px;">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-top px-4 py-2.5 bg-light">
                            <button type="button" class="btn btn-light btn-sm" wire:click="$set('folderModalOpen', false)">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm">Create Folder</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
