<?php

namespace App\Providers;

use App\Models\SecureDocument;
use App\Policies\SecureDocumentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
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

        // Explicitly register QR Livewire components for case-sensitive Linux environments
        Livewire::component('qr.qr-library', \App\Livewire\Qr\QrLibrary::class);
        Livewire::component('qr.create-qr-wizard', \App\Livewire\Qr\CreateQrWizard::class);
        Livewire::component('qr.bulk-qr-generator', \App\Livewire\Qr\BulkQrGenerator::class);
        Livewire::component('qr-library', \App\Livewire\Qr\QrLibrary::class);
        Livewire::component('create-qr-wizard', \App\Livewire\Qr\CreateQrWizard::class);
        Livewire::component('bulk-qr-generator', \App\Livewire\Qr\BulkQrGenerator::class);
    }
}
