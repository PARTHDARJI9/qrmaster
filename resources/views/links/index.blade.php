@extends('layouts.app')

@section('title', 'All Links')
@section('breadcrumb', 'Links')

@section('header')
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Links Management</h4>
        <p class="text-secondary small mb-0">
            Create, search, filter, and manage your short URLs and destinations.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('links.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1.5 shadow-sm">
            <i class="bi bi-plus-lg"></i>
            <span>Create Short Link</span>
        </a>
    </div>
</div>
@endsection

@section('content')
<!-- Search and Filter Bar -->
<div class="card shadow-sm border bg-white p-3 mb-4">
    <form method="GET" action="{{ route('links.index') }}" class="row g-2 align-items-center">
        <!-- Search Input -->
        <div class="col-12 col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light text-muted border-end-0">
                    <i class="bi bi-search"></i>
                </span>
                <input
                    type="text"
                    name="search"
                    class="form-control border-start-0"
                    placeholder="Search title, slug, or URL..."
                    value="{{ request('search') }}"
                >
            </div>
        </div>

        <!-- Status Filter -->
        <div class="col-6 col-md-2">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                <option value="protected" {{ request('status') === 'protected' ? 'selected' : '' }}>Password Protected</option>
            </select>
        </div>

        <!-- Tag Filter -->
        <div class="col-6 col-md-2">
            <select name="tag" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Tags</option>
                @foreach ($allTags as $tag)
                    <option value="{{ $tag }}" {{ request('tag') === $tag ? 'selected' : '' }}>{{ $tag }}</option>
                @endforeach
            </select>
        </div>

        <!-- Sort Filter -->
        <div class="col-6 col-md-2">
            <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="newest" {{ request('sort') === 'newest' ? 'selected' : '' }}>Newest First</option>
                <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                <option value="clicks_desc" {{ request('sort') === 'clicks_desc' ? 'selected' : '' }}>Most Clicks</option>
                <option value="clicks_asc" {{ request('sort') === 'clicks_asc' ? 'selected' : '' }}>Fewest Clicks</option>
                <option value="title" {{ request('sort') === 'title' ? 'selected' : '' }}>Title (A-Z)</option>
            </select>
        </div>

        <!-- Actions -->
        <div class="col-6 col-md-2 d-flex gap-1 justify-content-end">
            <button type="submit" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                <i class="bi bi-funnel"></i>
                <span>Filter</span>
            </button>
            @if (request()->hasAny(['search', 'status', 'tag', 'sort']))
                <a href="{{ route('links.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                    <i class="bi bi-x-circle"></i>
                </a>
            @endif
        </div>
    </form>
</div>

<!-- Links Table Card -->
<div class="card shadow-sm border bg-white overflow-hidden mb-4">
    @if ($links->count() > 0)
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th style="min-width: 240px;">Title & Short URL</th>
                        <th style="min-width: 260px;">Original Destination</th>
                        <th>Tags</th>
                        <th>Status</th>
                        <th class="text-center">Clicks</th>
                        <th>Created</th>
                        <th class="text-end" style="min-width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($links as $link)
                        <tr>
                            <!-- Title & Short URL -->
                            <td>
                                <div class="fw-bold text-dark">
                                    <a href="{{ route('links.show', $link) }}" class="text-dark text-decoration-none hover-primary">
                                        {{ $link->title }}
                                    </a>
                                </div>
                                <div class="d-flex align-items-center gap-1.5 mt-0.5">
                                    <span class="text-primary font-monospace small fw-medium" id="slug-text-{{ $link->id }}">
                                        {{ url('/' . $link->slug) }}
                                    </span>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-link p-0 text-muted copy-btn"
                                        data-copy-target="{{ url('/' . $link->slug) }}"
                                        data-bs-toggle="tooltip"
                                        title="Copy short link"
                                    >
                                        <i class="bi bi-clipboard fs-7"></i>
                                    </button>
                                </div>
                            </td>

                            <!-- Original Destination -->
                            <td>
                                <div class="text-truncate text-secondary small" style="max-width: 320px;" title="{{ $link->original_url }}">
                                    <a href="{{ $link->original_url }}" target="_blank" rel="noopener noreferrer" class="text-secondary text-decoration-none">
                                        <i class="bi bi-box-arrow-up-right me-1 fs-8"></i>
                                        <span>{{ $link->original_url }}</span>
                                    </a>
                                </div>
                                @if ($link->description)
                                    <small class="text-muted text-truncate d-block" style="max-width: 300px;">
                                        {{ $link->description }}
                                    </small>
                                @endif
                            </td>

                            <!-- Tags -->
                            <td>
                                @forelse ($link->tags as $tag)
                                    <span class="badge rounded-pill me-1 text-white fs-8" style="background-color: {{ $tag->color ?? '#1e40af' }};">
                                        {{ $tag->name }}
                                    </span>
                                @empty
                                    <span class="text-muted small">&mdash;</span>
                                @endforelse
                            </td>

                            <!-- Status -->
                            <td>
                                @if ($link->isExpired())
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">
                                        <i class="bi bi-clock-history me-0.5"></i> Expired
                                    </span>
                                @elseif ($link->status === 'inactive')
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill">
                                        <i class="bi bi-pause-circle me-0.5"></i> Inactive
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                                        <i class="bi bi-check-circle me-0.5"></i> Active
                                    </span>
                                @endif

                                @if ($link->isPasswordProtected())
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill ms-1" data-bs-toggle="tooltip" title="Password protected">
                                        <i class="bi bi-lock-fill"></i>
                                    </span>
                                @endif
                            </td>

                            <!-- Total Clicks -->
                            <td class="text-center">
                                <span class="fw-bold text-dark fs-7">
                                    {{ number_format($link->total_clicks) }}
                                </span>
                            </td>

                            <!-- Created Date -->
                            <td class="text-muted small">
                                {{ $link->created_at->format('M d, Y') }}
                            </td>

                            <!-- Actions -->
                            <td class="text-end">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="{{ route('links.show', $link) }}" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="View details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('links.edit', $link) }}" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Edit link">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal-{{ $link->id }}"
                                        title="Delete link"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>

                                <!-- Delete Confirmation Modal -->
                                <x-modal id="deleteModal-{{ $link->id }}" title="Delete Short Link">
                                    <p class="text-secondary mb-3">
                                        Are you sure you want to delete short link <strong>{{ $link->title }}</strong> (<code>{{ $link->slug }}</code>)?
                                    </p>
                                    <p class="text-muted small mb-0">
                                        This will deactivate redirects for this slug. Click history will be preserved.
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
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($links->hasPages())
            <div class="px-4 py-3 border-top bg-light d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    Showing {{ $links->firstItem() }} to {{ $links->lastItem() }} of {{ $links->total() }} links
                </small>
                <div>
                    {{ $links->links() }}
                </div>
            </div>
        @endif
    @else
        <x-empty-state
            icon="bi-link-45deg"
            title="No Short Links Found"
            description="No links match your current search and filter criteria. Create a new link to get started."
        >
            <a href="{{ route('links.create') }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                <i class="bi bi-plus-lg"></i>
                <span>Create Short Link</span>
            </a>
            @if (request()->hasAny(['search', 'status', 'tag', 'sort']))
                <a href="{{ route('links.index') }}" class="btn btn-sm btn-outline-secondary">
                    <span>Clear Filters</span>
                </a>
            @endif
        </x-empty-state>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.copy-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const textToCopy = btn.getAttribute('data-copy-target');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(textToCopy).then(() => {
                    const icon = btn.querySelector('i');
                    const originalClass = icon.className;
                    icon.className = 'bi bi-check-lg text-success fs-7';
                    setTimeout(() => {
                        icon.className = originalClass;
                    }, 2000);
                });
            }
        });
    });
});
</script>
@endpush
