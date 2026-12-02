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

        $flagPath = storage_path('framework/db_verified.flag');

        if (! self::$verified && ! app()->runningUnitTests() && ! is_file($flagPath)) {
            $lockPath = storage_path('framework/migrate.lock');
            $fp = @fopen($lockPath, 'c+');
            if ($fp) {
                @flock($fp, LOCK_EX);
            }

            try {
                $needsSessions = config('session.driver') === 'database' && ! Schema::hasTable('sessions');
                $needsUsers = ! Schema::hasTable('users');

                if ($needsUsers || $needsSessions) {
                    Artisan::call('migrate', ['--force' => true]);

                    if (! Schema::hasTable('users')) {
                        throw new \RuntimeException('Migrations finished without creating users table. Output: ' . trim(Artisan::output()));
                    }
                }

                if (! \App\Models\User::where('email', 'parmarparth1718@gmail.com')->exists()) {
                    Artisan::call('db:seed', ['--class' => 'AdminUserSeeder', '--force' => true]);
                }

                self::$verified = true;
                @file_put_contents($flagPath, date('c'));
            } catch (Throwable $e) {
                error_log('[QRMASTER EnsureDatabaseMigrated] ' . $e->getMessage());

                return response(
                    '<h2>QRMASTER Database Initialization Error</h2>'
                    . '<p>Connection: <code>' . e((string) config('database.default')) . '</code></p>'
                    . '<pre style="background:#f8fafc;padding:12px;border:1px solid #cbd5e1;border-radius:8px;white-space:pre-wrap;">'
                    . e($e->getMessage() . "\n" . trim(Artisan::output()))
                    . '</pre>',
                    503,
                    ['Content-Type' => 'text/html; charset=UTF-8']
                );
            } finally {
                if ($fp) {
                    @flock($fp, LOCK_UN);
                    @fclose($fp);
                }
            }
        }

        return $next($request);
    }
}
