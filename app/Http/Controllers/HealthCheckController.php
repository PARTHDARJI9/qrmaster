<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class HealthCheckController extends Controller
{
    /**
     * Handle the health check request.
     */
    public function __invoke(): JsonResponse
    {
        $dbStatus = 'connected';
        $dbError = null;
        $httpStatus = 200;

        try {
            DB::connection()->getPdo();
            // Test simple query
            DB::select('SELECT 1');
        } catch (Throwable $e) {
            $dbStatus = 'disconnected';
            $dbError = config('app.debug') ? $e->getMessage() : 'Unable to connect to database';
            $httpStatus = 503;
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

        $data = [
            'status' => ($httpStatus === 200 && $storageWritable) ? 'ok' : 'degraded',
            'app' => config('app.name', 'LinkScope Analytics'),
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

        return response()->json($data, $httpStatus);
    }
}
