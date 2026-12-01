<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureDatabaseMigrated
{
    private static bool $verified = false;

    /**
     * Guarantee core database tables exist before Session/Auth middleware runs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('health')) {
            return $next($request);
        }

        if (! self::$verified && ! app()->runningUnitTests()) {
            try {
                $needsSessions = config('session.driver') === 'database' && ! Schema::hasTable('sessions');
                $needsUsers = ! Schema::hasTable('users');

                if ($needsUsers || $needsSessions) {
                    $lockPath = storage_path('framework/migrate.lock');
                    $fp = @fopen($lockPath, 'c+');
                    if ($fp) {
                        @flock($fp, LOCK_EX);
                    }

                    try {
                        // Re-check inside lock in case another worker just migrated
                        if (! Schema::hasTable('users') || (config('session.driver') === 'database' && ! Schema::hasTable('sessions'))) {
                            Artisan::call('migrate', ['--force' => true]);
                            if (! Schema::hasTable('users')) {
                                throw new \RuntimeException('Migrations completed without creating users table.');
                            }
                            Artisan::call('db:seed', ['--class' => 'AdminUserSeeder', '--force' => true]);
                        }
                    } finally {
                        if ($fp) {
                            @flock($fp, LOCK_UN);
                            @fclose($fp);
                        }
                    }
                }

                self::$verified = true;
            } catch (Throwable $e) {
                error_log('[QRMASTER EnsureDatabaseMigrated] ' . $e->getMessage());
                if (config('session.driver') === 'database') {
                    config(['session.driver' => 'file']);
                }
            }
        }

        return $next($request);
    }
}
