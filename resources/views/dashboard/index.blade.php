@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('header')
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Overview Dashboard</h4>
        <p class="text-secondary small mb-0">
            Welcome back, {{ auth()->user()->name }}. System ready for link creation, redirection, and traffic tracking.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ Route::has('links.create') ? route('links.create') : url('/links/create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1.5 shadow-sm">
            <i class="bi bi-plus-lg"></i>
            <span>Create Short Link</span>
        </a>
    </div>
</div>
@endsection

@section('content')
<!-- KPI Metric Cards Grid -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Total Links"
            value="{{ $totalLinks ?? 0 }}"
            icon="bi-link-45deg"
            icon-bg="bg-primary-subtle"
            icon-color="text-primary"
            badge-text="0 Active"
            badge-color="primary"
            subtext="0 Expired"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Total Clicks"
            value="{{ $totalClicks ?? 0 }}"
            icon="bi-cursor-fill"
            icon-bg="bg-info-subtle"
            icon-color="text-info"
            badge-text="All Events"
            badge-color="info"
            subtext="HTTP 302"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Human Visitors"
            value="{{ $humanClicks ?? 0 }}"
            icon="bi-people-fill"
            icon-bg="bg-success-subtle"
            icon-color="text-success"
            badge-text="Privacy Safe"
            badge-color="success"
            subtext="Estimated unique"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-kpi-card
            title="Bot Traffic"
            value="{{ $botClicks ?? 0 }}"
            icon="bi-robot"
            icon-bg="bg-warning-subtle"
            icon-color="text-warning"
            badge-text="Heuristic"
            badge-color="warning"
            subtext="Separated filter"
        />
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Traffic Trend Chart Container (Placeholder UI) -->
    <div class="col-lg-8">
        <x-card title="Traffic Trend" subtitle="Daily redirect events over time">
            <x-slot:headerActions>
                <div class="btn-group btn-group-sm" role="group" aria-label="Date range selection">
                    <button type="button" class="btn btn-outline-secondary active">7 Days</button>
                    <button type="button" class="btn btn-outline-secondary">30 Days</button>
                    <button type="button" class="btn btn-outline-secondary">All Time</button>
                </div>
            </x-slot:headerActions>

            <x-empty-state
                icon="bi-graph-up"
                title="No Traffic Recorded Yet"
                description="Once visitors follow your short links, daily and hourly traffic trends will appear here."
            >
                <a href="{{ Route::has('links.create') ? route('links.create') : url('/links/create') }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                    <i class="bi bi-plus-circle"></i>
                    <span>Create First Link</span>
                </a>
            </x-empty-state>
        </x-card>
    </div>

    <!-- System Architecture & Privacy Status -->
    <div class="col-lg-4">
        <x-card title="Privacy & Security" subtitle="Active tracking safeguards">
            <div class="list-group list-group-flush small">
                <div class="list-group-item px-0 py-2.5 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check text-success fs-6"></i>
                        <span>IP Anonymization</span>
                    </div>
                    <span class="badge bg-success-subtle text-success">HMAC-SHA256</span>
                </div>
                <div class="list-group-item px-0 py-2.5 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-lock-fill text-primary fs-6"></i>
                        <span>Single Administrator</span>
                    </div>
                    <span class="badge bg-primary-subtle text-primary">Restricted</span>
                </div>
                <div class="list-group-item px-0 py-2.5 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-filter-circle text-warning fs-6"></i>
                        <span>Bot Detection</span>
                    </div>
                    <span class="badge bg-warning-subtle text-warning">Heuristic Filter</span>
                </div>
                <div class="list-group-item px-0 py-2.5 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-arrow-repeat text-info fs-6"></i>
                        <span>Redirect Strategy</span>
                    </div>
                    <span class="badge bg-info-subtle text-info">HTTP 302 Default</span>
                </div>
            </div>
        </x-card>
    </div>
</div>

<!-- Top Performing Links Table (Empty State Display) -->
<x-card title="Top Performing Links" subtitle="Ranked by total click count">
    <x-empty-state
        icon="bi-link-45deg"
        title="No Links Created"
        description="Your short links will appear here with destination URLs, click volumes, and quick management actions."
    />
</x-card>
@endsection
