@extends('layouts.app')

@section('title', 'Create Short Link')
@section('breadcrumb')
<a href="{{ route('links.index') }}" class="text-decoration-none text-muted">Links</a> / Create
@endsection

@section('header')
<div class="d-flex align-items-center justify-content-between">
    <div>
        <h4 class="fw-bold text-dark mb-1">Create Short Link</h4>
        <p class="text-secondary small mb-0">Generate a new short URL with optional tags, expiry, and protection.</p>
    </div>
    <a href="{{ route('links.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
        <i class="bi bi-arrow-left"></i>
        <span>Back to Links</span>
    </a>
</div>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border bg-white p-4 mb-4">
            <form method="POST" action="{{ route('links.store') }}" novalidate>
                @csrf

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
                            placeholder="https://example.com/very/long/destination/url"
                            value="{{ old('original_url') }}"
                            required
                            autofocus
                        >
                        @error('original_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <small class="text-muted d-block mt-1">Must be a valid HTTP or HTTPS destination URL.</small>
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
                            placeholder="e.g. Black Friday Campaign Landing Page"
                            value="{{ old('title') }}"
                            required
                        >
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <small class="text-muted d-block mt-1">A recognizable name to identify this link in analytics reports.</small>
                </div>

                <!-- Custom Short Slug -->
                <div class="mb-4">
                    <label for="slug" class="form-label fw-semibold text-dark small">
                        Custom Slug (Short Code)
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
                            placeholder="{{ $suggestedSlug }}"
                            value="{{ old('slug', $suggestedSlug) }}"
                        >
                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            id="randomizeSlugBtn"
                            title="Regenerate random slug"
                        >
                            <i class="bi bi-shuffle"></i>
                        </button>
                        @error('slug')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <small class="text-muted d-block mt-1">
                        Leave blank to auto-generate. Only alphanumeric characters, hyphens, and underscores are allowed.
                    </small>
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
                            placeholder="marketing, social, twitter, promo"
                            value="{{ old('tags') }}"
                        >
                        @error('tags')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <small class="text-muted d-block mt-1">Group and categorize your links for focused analytics filtering.</small>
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
                        placeholder="Internal notes regarding campaign goals, target audience, or UTM usage..."
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Advanced Options Accordion -->
                <div class="accordion mb-4" id="advancedOptionsAccordion">
                    <div class="accordion-item border rounded-3 overflow-hidden">
                        <h2 class="accordion-header" id="headingAdvanced">
                            <button class="accordion-button collapsed py-2.5 px-3 bg-light text-dark fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAdvanced" aria-expanded="false" aria-controls="collapseAdvanced">
                                <i class="bi bi-sliders me-2 text-primary"></i>
                                <span>Advanced Controls: Status, Expiry &amp; Password</span>
                            </button>
                        </h2>
                        <div id="collapseAdvanced" class="accordion-collapse collapse" aria-labelledby="headingAdvanced" data-bs-parent="#advancedOptionsAccordion">
                            <div class="accordion-body p-3 bg-white">
                                <!-- Status Selection -->
                                <div class="mb-3">
                                    <label class="form-label fw-semibold text-dark small">Link Status</label>
                                    <div class="d-flex gap-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="status" id="statusActive" value="active" {{ old('status', 'active') === 'active' ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="statusActive">
                                                <strong class="text-success">Active</strong> &mdash; Accepts redirects normally
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="status" id="statusInactive" value="inactive" {{ old('status') === 'inactive' ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="statusInactive">
                                                <strong class="text-secondary">Inactive</strong> &mdash; Pauses redirects
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-3 text-muted">

                                <!-- Expiration Date -->
                                <div class="mb-3">
                                    <label for="expires_at" class="form-label fw-semibold text-dark small">
                                        Link Expiration Date &amp; Time
                                    </label>
                                    <input
                                        type="datetime-local"
                                        name="expires_at"
                                        id="expires_at"
                                        class="form-control form-control-sm @error('expires_at') is-invalid @enderror"
                                        value="{{ old('expires_at') }}"
                                    >
                                    @error('expires_at')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted d-block mt-1">Optional. The link will cease redirecting after this UTC timestamp.</small>
                                </div>

                                <hr class="my-3 text-muted">

                                <!-- Password Protection -->
                                <div class="mb-2">
                                    <label for="password" class="form-label fw-semibold text-dark small">
                                        Optional Password Protection
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted border-end-0">
                                            <i class="bi bi-lock"></i>
                                        </span>
                                        <input
                                            type="password"
                                            name="password"
                                            id="password"
                                            class="form-control border-start-0 @error('password') is-invalid @enderror"
                                            placeholder="Enter link password..."
                                            autocomplete="new-password"
                                        >
                                        @error('password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <small class="text-muted d-block mt-1">
                                        If set, visitors must enter this password before being redirected to the destination.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Action Buttons -->
                <div class="d-flex align-items-center justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('links.index') }}" class="btn btn-light px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4 d-inline-flex align-items-center gap-1.5 shadow-sm">
                        <i class="bi bi-check-lg"></i>
                        <span>Create Short Link</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const alphabet = '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
    const slugInput = document.getElementById('slug');
    const randomizeBtn = document.getElementById('randomizeSlugBtn');

    if (randomizeBtn && slugInput) {
        randomizeBtn.addEventListener('click', () => {
            let result = '';
            for (let i = 0; i < 6; i++) {
                result += alphabet.charAt(Math.floor(Math.random() * alphabet.length));
            }
            slugInput.value = result;
        });
    }
});
</script>
@endpush
