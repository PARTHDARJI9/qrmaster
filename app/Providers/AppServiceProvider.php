<?php

namespace App\Providers;

use App\Models\SecureDocument;
use App\Policies\SecureDocumentPolicy;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    private static bool $schemaChecked = false;
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\GeoIPService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(SecureDocument::class, SecureDocumentPolicy::class);

        if (app()->environment('production') || env('APP_ENV') === 'production' || request()->server->has('HTTP_X_FORWARDED_PROTO') || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }

        // Runtime resilience guard: if a cold container boots with an unmigrated database,
        // auto-migrate before Session/Auth middleware throws "no such table: sessions" or "users".
        if (! self::$schemaChecked && ! app()->runningInConsole() && ! app()->runningUnitTests()) {
            self::$schemaChecked = true;
            try {
                $needsSessions = config('session.driver') === 'database' && ! Schema::hasTable('sessions');
                $needsCoreTables = ! Schema::hasTable('users');

                if ($needsSessions || $needsCoreTables) {
                    Artisan::call('migrate', ['--force' => true]);
                    if ($needsCoreTables) {
                        Artisan::call('db:seed', ['--class' => 'AdminUserSeeder', '--force' => true]);
                    }
                    if ($needsSessions && ! Schema::hasTable('sessions')) {
                        config(['session.driver' => 'file']);
                    }
                }
            } catch (Throwable) {
                if (config('session.driver') === 'database') {
                    config(['session.driver' => 'file']);
                }
            }
        }

        // Explicitly register QR Livewire components for case-sensitive Linux environments
        Livewire::component('qr.qr-library', \App\Livewire\Qr\QrLibrary::class);
        Livewire::component('qr.create-qr-wizard', \App\Livewire\Qr\CreateQrWizard::class);
        Livewire::component('qr.bulk-qr-generator', \App\Livewire\Qr\BulkQrGenerator::class);
        Livewire::component('qr-library', \App\Livewire\Qr\QrLibrary::class);
        Livewire::component('create-qr-wizard', \App\Livewire\Qr\CreateQrWizard::class);
        Livewire::component('bulk-qr-generator', \App\Livewire\Qr\BulkQrGenerator::class);
    }
}
