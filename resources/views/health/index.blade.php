<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>System Health &middot; {{ config('app.name', 'QRMASTER') }}</title>
    @include('partials.favicon')

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Assets via Vite -->
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])

    <style>
        .pulse-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            position: relative;
        }
        .pulse-dot.pulse-success {
            background-color: #198754;
            box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.7);
            animation: pulse-green 2s infinite;
        }
        .pulse-dot.pulse-danger {
            background-color: #dc3545;
            box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
            animation: pulse-red 2s infinite;
        }
        @keyframes pulse-green {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.7);
            }
            70% {
                transform: scale(1);
                box-shadow: 0 0 0 8px rgba(25, 135, 84, 0);
            }
            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(25, 135, 84, 0);
            }
        }
        @keyframes pulse-red {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
            }
            70% {
                transform: scale(1);
                box-shadow: 0 0 0 8px rgba(220, 53, 69, 0);
            }
            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
            }
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
    </style>
</head>
<body class="bg-light min-vh-100 d-flex flex-column">

    <!-- Top Navigation Bar -->
    <header class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top py-2.5 shadow-xs">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-primary" href="{{ url('/') }}">
                <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-3 p-1.5 shadow-sm" style="width: 34px; height: 34px;">
                    <i class="bi bi-qr-code fs-5"></i>
                </div>
                <div class="d-flex flex-column">
                    <span class="lh-1 text-dark">QRMASTER</span>
                    <span class="text-muted fw-normal" style="font-size: 0.7rem;">Personal QR Studio</span>
                </div>
            </a>

            <div class="d-flex align-items-center gap-2 ms-auto">
                <a href="{{ route('health', ['format' => 'json']) }}" target="_blank" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5">
                    <i class="bi bi-code-slash"></i>
                    <span class="d-none d-sm-inline">Raw JSON</span>
                </a>
                <button type="button" onclick="window.location.reload();" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1.5">
                    <i class="bi bi-arrow-clockwise"></i>
                    <span class="d-none d-sm-inline">Refresh</span>
                </button>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                @else
                    <a href="{{ route('home') }}" class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1.5">
                        <i class="bi bi-house"></i>
                        <span>Home</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-grow-1 py-4 py-md-5">
        <div class="container" style="max-width: 960px;">

            <!-- Hero Status Banner -->
            <div class="card border-0 shadow-sm mb-4 overflow-hidden">
                <div class="card-body p-4 p-md-5 @if($isHealthy) bg-success-subtle text-success-emphasis border-start border-success border-5 @else bg-danger-subtle text-danger-emphasis border-start border-danger border-5 @endif">
                    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="pulse-dot @if($isHealthy) pulse-success @else pulse-danger @endif"></span>
                            <div>
                                <h1 class="h3 fw-bold mb-1 d-flex align-items-center gap-2">
                                    @if($isHealthy)
                                        All Systems Operational
                                    @else
                                        System Attention Required
                                    @endif
                                </h1>
                                <p class="mb-0 text-muted small">
                                    @if($isHealthy)
                                        Database, storage subsystems, and application runtime are operating normally.
                                    @else
                                        One or more critical subsystems reported degraded connectivity or write errors.
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="d-flex flex-column align-items-md-end">
                            <span class="badge @if($isHealthy) bg-success @else bg-danger @endif px-3 py-2 rounded-pill fs-7 fw-semibold shadow-xs">
                                HTTP {{ $isHealthy ? '200 OK' : '503 Service Unavailable' }}
                            </span>
                            <small class="text-muted mt-1 font-mono fs-8">Checked: {{ $data['timestamp'] }}</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Core Services Health Cards Grid -->
            <div class="row g-3 g-md-4 mb-4">
                <!-- Database Component -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-3.5">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-3 p-2">
                                    <i class="bi bi-database fs-5"></i>
                                </div>
                                @if($data['database']['status'] === 'connected')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Connected</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Failed</span>
                                @endif
                            </div>
                            <h6 class="fw-bold mb-1 text-dark">Database</h6>
                            <p class="text-muted small mb-2 font-mono fs-8">{{ $data['database']['connection'] }}:{{ $data['database']['database'] }}</p>
                            <div class="small text-muted border-top pt-2 mt-auto d-flex align-items-center justify-content-between">
                                <span>Ping Query:</span>
                                <span class="fw-semibold {{ $data['database']['status'] === 'connected' ? 'text-success' : 'text-danger' }}">
                                    {{ $data['database']['status'] === 'connected' ? 'SELECT 1 OK' : 'Unreachable' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Storage Component -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-3.5">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-inline-flex align-items-center justify-content-center bg-info-subtle text-info rounded-3 p-2">
                                    <i class="bi bi-hdd-network fs-5"></i>
                                </div>
                                @if($data['storage']['writable'])
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Writable</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Read-Only</span>
                                @endif
                            </div>
                            <h6 class="fw-bold mb-1 text-dark">Storage Subsystem</h6>
                            <p class="text-muted small mb-2 font-mono fs-8">framework/cache</p>
                            <div class="small text-muted border-top pt-2 mt-auto d-flex align-items-center justify-content-between">
                                <span>Disk Write:</span>
                                <span class="fw-semibold {{ $data['storage']['writable'] ? 'text-success' : 'text-danger' }}">
                                    {{ $data['storage']['writable'] ? 'Permitted' : 'Blocked' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- GeoIP Component -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-3.5">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning-emphasis rounded-3 p-2">
                                    <i class="bi bi-geo-alt fs-5"></i>
                                </div>
                                @if($geoIpConfigured)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Active</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill">Optional</span>
                                @endif
                            </div>
                            <h6 class="fw-bold mb-1 text-dark">GeoLite2 Engine</h6>
                            <p class="text-muted small mb-2 font-mono fs-8">Local MaxMind</p>
                            <div class="small text-muted border-top pt-2 mt-auto d-flex align-items-center justify-content-between">
                                <span>City Database:</span>
                                <span class="fw-semibold {{ $geoIpConfigured ? 'text-success' : 'text-muted' }}">
                                    {{ $geoIpConfigured ? 'Loaded' : 'Graceful Fallback' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- App Runtime -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-3.5">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-inline-flex align-items-center justify-content-center bg-purple-subtle text-primary rounded-3 p-2">
                                    <i class="bi bi-cpu fs-5"></i>
                                </div>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">{{ $data['environment'] }}</span>
                            </div>
                            <h6 class="fw-bold mb-1 text-dark">Runtime</h6>
                            <p class="text-muted small mb-2 font-mono fs-8">PHP {{ $phpVersion }}</p>
                            <div class="small text-muted border-top pt-2 mt-auto d-flex align-items-center justify-content-between">
                                <span>Latency:</span>
                                <span class="fw-semibold text-primary font-mono">{{ $responseTimeMs }} ms</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Diagnostics Table -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h5 class="card-title fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check text-primary"></i>
                        <span>System Diagnostics &amp; Environment Details</span>
                    </h5>
                    <span class="badge bg-light text-secondary border font-mono fs-8">v{{ $data['version'] }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <tbody>
                            <tr>
                                <th class="text-muted fw-medium py-3 ps-4" style="width: 250px;">Application Name</th>
                                <td class="fw-semibold text-dark py-3">{{ $data['app'] }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted fw-medium py-3 ps-4">Environment Mode</th>
                                <td class="py-3">
                                    <span class="badge {{ $data['environment'] === 'production' ? 'bg-success' : 'bg-secondary' }} px-2.5 py-1">
                                        {{ $data['environment'] }}
                                    </span>
                                    @if(config('app.debug'))
                                        <span class="badge bg-warning text-dark px-2.5 py-1 ms-1">Debug Enabled</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-muted fw-medium py-3 ps-4">Framework Version</th>
                                <td class="py-3 font-mono text-dark">Laravel {{ $laravelVersion }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted fw-medium py-3 ps-4">PHP Runtime Version</th>
                                <td class="py-3 font-mono text-dark">PHP {{ $phpVersion }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted fw-medium py-3 ps-4">Database Connection</th>
                                <td class="py-3">
                                    <span class="font-mono text-dark">{{ $data['database']['connection'] }} &middot; {{ $data['database']['database'] }}</span>
                                    @if($data['database']['error'])
                                        <div class="text-danger mt-1 font-mono fs-8">{{ $data['database']['error'] }}</div>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-muted fw-medium py-3 ps-4">Cache &amp; Storage Access</th>
                                <td class="py-3 font-mono text-dark">
                                    {{ storage_path('framework/cache') }}
                                    <span class="badge bg-success-subtle text-success ms-2">Writable</span>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-muted fw-medium py-3 ps-4">Server Software</th>
                                <td class="py-3 font-mono text-dark">{{ $serverSoftware }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted fw-medium py-3 ps-4">Server Local Time</th>
                                <td class="py-3 font-mono text-dark">{{ $serverTime }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick JSON Preview & Developer Details -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="card-title fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-filetype-json text-secondary"></i>
                        <span>JSON Payload Preview</span>
                    </h6>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2.5" onclick="navigator.clipboard.writeText(document.getElementById('json-content').innerText); this.innerText='Copied!'; setTimeout(() => this.innerText='Copy JSON', 2000);">
                        <i class="bi bi-clipboard me-1"></i>Copy JSON
                    </button>
                </div>
                <div class="card-body p-0">
                    <pre class="bg-dark text-light p-3 mb-0 font-mono fs-8 rounded-bottom overflow-x-auto" id="json-content"><code>{{ json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-top py-3 text-center text-muted small mt-auto">
        <div class="container d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
            <div>
                LinkScope Analytics &copy; {{ date('Y') }} &middot; Real-time Diagnostic Suite
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('health', ['format' => 'json']) }}" class="text-decoration-none text-muted">JSON Endpoint</a>
                <span class="text-muted">&middot;</span>
                <a href="{{ route('home') }}" class="text-decoration-none text-muted">Overview</a>
            </div>
        </div>
    </footer>

</body>
</html>
