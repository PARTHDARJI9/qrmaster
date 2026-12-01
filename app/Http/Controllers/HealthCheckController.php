<?php

namespace App\Http\Controllers;

use App\Services\GeoIPService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class HealthCheckController extends Controller
{
    /**
     * Handle the health check request.
     */
    public function __invoke(Request $request, GeoIPService $geoIpService): JsonResponse|Response|View
    {
        $startTime = microtime(true);
        $dbStatus = 'connected';
        $dbError = null;
        $httpStatus = 200;

        try {
            DB::connection()->getPdo();
            // Test simple query execution
            DB::select('SELECT 1');
        } catch (Throwable $e) {
            $dbStatus = 'disconnected';
            $dbError = config('app.debug') ? $e->getMessage() : 'Unable to connect to database';
            // Return 503 only when ?strict=1 is explicitly requested so Render health probes do not mask diagnostics behind 502
            if ($request->boolean('strict', false)) {
                $httpStatus = 503;
            }
        }

        $storageWritable = is_writable(storage_path('framework/cache'));
        if (! $storageWritable && is_dir(storage_path('framework/cache'))) {
            // Check fallback write
            $testFile = storage_path('framework/cache/.health_check_' . uniqid());
            $storageWritable = (@file_put_contents($testFile, '1') !== false);
            if ($storageWritable) {
                @unlink($testFile);
            }
        }

        $geoIpConfigured = $geoIpService->isConfigured();
        $responseTimeMs = round((microtime(true) - $startTime) * 1000, 2);

        $data = [
            'status' => ($httpStatus === 200 && $storageWritable) ? 'ok' : 'degraded',
            'app' => config('app.name', 'QRMASTER'),
            'version' => '1.0.0',
            'environment' => config('app.env'),
            'database' => [
                'status' => $dbStatus,
                'connection' => config('database.default'),
                'database' => config('database.connections.' . config('database.default') . '.database'),
                'error' => $dbError,
            ],
            'storage' => [
                'writable' => $storageWritable,
            ],
            'timestamp' => now()->toIso8601String(),
        ];

        // Return JSON if client explicitly requests JSON (via Accept header, Ajax, or ?format=json query param)
        if ($request->expectsJson() || $request->query('format') === 'json') {
            return response()->json($data, $httpStatus);
        }

        // Return rich HTML diagnostics dashboard for browsers
        return response()->view('health.index', [
            'data' => $data,
            'isHealthy' => $data['status'] === 'ok',
            'responseTimeMs' => $responseTimeMs,
            'geoIpConfigured' => $geoIpConfigured,
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => \Illuminate\Foundation\Application::VERSION,
            'serverSoftware' => $_SERVER['SERVER_SOFTWARE'] ?? 'PHP CLI / Built-in',
            'serverTime' => now()->format('Y-m-d H:i:s T'),
        ], $httpStatus);
    }
}
