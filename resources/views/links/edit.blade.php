@extends('layouts.app')

@section('title', 'Edit Link')
@section('breadcrumb')
<a href="{{ route('links.index') }}" class="text-decoration-none text-muted">Links</a> / Edit
@endsection

@section('header')
<div class="d-flex align-items-center justify-content-between">
    <div>
        <h4 class="fw-bold text-dark mb-1">Edit Short Link</h4>
        <p class="text-secondary small mb-0">Update destination, short slug, tags, or access controls.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('links.show', $link) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-eye"></i>
            <span>View Details</span>
        </a>
        <a href="{{ route('links.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Back to Links</span>
        </a>
    </div>
</div>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border bg-white p-4 mb-4">
            <form method="POST" action="{{ route('links.update', $link) }}" novalidate>
                @csrf
                @method('PUT')

                <!-- Destination URL -->
                <div class="mb-4">
                    <label for="original_url" class="form-label fw-semibold text-dark small">
                        Destination URL <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0">
                            <i class="bi bi-globe"></i>
                        </span>
                        <input
                            type="url"
                            name="original_url"
                            id="original_url"
                            class="form-control border-start-0 @error('original_url') is-invalid @enderror"
                            value="{{ old('original_url', $link->original_url) }}"
                            required
                        >
                        @error('original_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Link Title -->
                <div class="mb-4">
                    <label for="title" class="form-label fw-semibold text-dark small">
                        Title / Label <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0">
                            <i class="bi bi-tag"></i>
                        </span>
                        <input
                            type="text"
                            name="title"
                            id="title"
                            class="form-control border-start-0 @error('title') is-invalid @enderror"
                            value="{{ old('title', $link->title) }}"
                            required
                        >
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Custom Short Slug -->
                <div class="mb-4">
                    <label for="slug" class="form-label fw-semibold text-dark small">
                        Short Slug
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted">
                            {{ rtrim(url('/'), '/') }}/
                        </span>
                        <input
                            type="text"
                            name="slug"
                            id="slug"
                            class="form-control @error('slug') is-invalid @enderror"
                            value="{{ old('slug', $link->slug) }}"
                        >
                        @error('slug')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <small class="text-muted d-block mt-1">Changing the slug will break any previously shared URLs using the old slug.</small>
                </div>

                <!-- Tags -->
                <div class="mb-4">
                    <label for="tags" class="form-label fw-semibold text-dark small">
                        Tags (Comma-separated)
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0">
                            <i class="bi bi-bookmarks"></i>
                        </span>
                        <input
                            type="text"
                            name="tags"
                            id="tags"
                            class="form-control border-start-0 @error('tags') is-invalid @enderror"
                            value="{{ old('tags', $tagsString) }}"
                        >
                        @error('tags')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Description / Notes -->
                <div class="mb-4">
                    <label for="description" class="form-label fw-semibold text-dark small">
                        Description &amp; Notes
                    </label>
                    <textarea
                        name="description"
                        id="description"
                        rows="3"
                        class="form-control @error('description') is-invalid @enderror"
                    >{{ old('description', $link->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Advanced Controls -->
                <div class="card bg-light border p-3 mb-4">
                    <h6 class="fw-semibold text-dark mb-3">
                        <i class="bi bi-sliders text-primary me-1"></i> Status, Expiry &amp; Password
                    </h6>

                    <!-- Status -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark small">Link Status</label>
                        <div class="d-flex gap-4">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="statusActive" value="active" {{ old('status', $link->status) === 'active' ? 'checked' : '' }}>
                                <label class="form-check-label small" for="statusActive">
                                    <strong class="text-success">Active</strong>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="statusInactive" value="inactive" {{ old('status', $link->status) === 'inactive' ? 'checked' : '' }}>
                                <label class="form-check-label small" for="statusInactive">
                                    <strong class="text-secondary">Inactive</strong> (Redirects paused)
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Expiration -->
                    <div class="mb-3">
                        <label for="expires_at" class="form-label fw-semibold text-dark small">
                            Expiration Date &amp; Time
                        </label>
                        <input
                            type="datetime-local"
                            name="expires_at"
                            id="expires_at"
                            class="form-control form-control-sm @error('expires_at') is-invalid @enderror"
                            value="{{ old('expires_at', $link->expires_at ? $link->expires_at->format('Y-m-d\TH:i') : '') }}"
                        >
                        @error('expires_at')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted d-block mt-1">Leave empty for a permanent, non-expiring link.</small>
                    </div>

                    <!-- Password Protection -->
                    <div class="mb-2">
                        <label for="password" class="form-label fw-semibold text-dark small d-flex align-items-center justify-content-between">
                            <span>Password Protection</span>
                            @if ($link->isPasswordProtected())
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                    <i class="bi bi-lock-fill"></i> Currently Protected
                                </span>
                            @endif
                        </label>

                        @if ($link->isPasswordProtected())
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="remove_password" id="removePassword" value="1">
                                <label class="form-check-label small text-danger" for="removePassword">
                                    Remove password protection from this link
                                </label>
                            </div>
                        @endif

                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control form-control-sm @error('password') is-invalid @enderror"
                            placeholder="{{ $link->isPasswordProtected() ? 'Enter new password to change...' : 'Set an optional password...' }}"
                            autocomplete="new-password"
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Form Action Buttons -->
                <div class="d-flex align-items-center justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('links.show', $link) }}" class="btn btn-light px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4 d-inline-flex align-items-center gap-1.5 shadow-sm">
                        <i class="bi bi-check-lg"></i>
                        <span>Save Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
