<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\LinkController;
use App\Http\Controllers\QRCodeController;
use App\Http\Controllers\QRAnalyticsController;
use App\Http\Controllers\QRBackupController;
use App\Http\Controllers\QRBulkStudioController;
use App\Http\Controllers\QRExportController;
use App\Http\Controllers\QRFileDeliveryController;
use App\Http\Controllers\QRRedirectController;
use App\Http\Controllers\QRStudioController;
use App\Http\Controllers\RedirectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

// Health check endpoint
Route::get('/health', HealthCheckController::class)->name('health');

// Locale Switcher (English / Gujarati)
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'gu'], true)) {
        session(['locale' => $locale]);
    }
    return back();
})->name('locale.switch');

// Controlled File Serving for File-based QR Codes
Route::get('/f/{uuid}', [QRFileDeliveryController::class, 'serve'])->name('qr.file.serve');
Route::get('/f/{uuid}/download', [QRFileDeliveryController::class, 'download'])->name('qr.file.download');

// Root route
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Authentication routes (Guest only for login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Protected Administrator Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('links', LinkController::class);
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // QR Codes & UTM Builder
    Route::get('/qr', [QRCodeController::class, 'index'])->name('qr.index');
    Route::get('/qr/library', [QRStudioController::class, 'library'])->name('qr.library');
    Route::get('/qr/bulk', [QRBulkStudioController::class, 'index'])->name('qr.bulk.index');
    Route::get('/qr/bulk/download-zip', [QRBulkStudioController::class, 'downloadZip'])->name('qr.bulk.download-zip');
    Route::get('/qr/backup/download', [QRBackupController::class, 'downloadZip'])->name('qr.backup.download');
    Route::get('/qr/backup/json', [QRBackupController::class, 'downloadJson'])->name('qr.backup.json');
    Route::post('/qr/backup/restore', [QRBackupController::class, 'restoreJson'])->name('qr.backup.restore');
    Route::get('/qr/live-stats', [QRAnalyticsController::class, 'liveStats'])->name('qr.analytics.live-stats');
    Route::get('/qr/geo-analytics', [QRAnalyticsController::class, 'geo'])->name('qr.analytics.geo');
    Route::get('/qr/analytics', [QRAnalyticsController::class, 'index'])->name('qr.analytics.index');
    Route::get('/qr/create', [QRStudioController::class, 'create'])->name('qr.create');
    Route::get('/qr/{qrCode}/edit', [QRStudioController::class, 'edit'])->name('qr.edit');
    Route::get('/qr/{qrCode}/analytics', [QRAnalyticsController::class, 'show'])->name('qr.analytics.show');
    Route::get('/qr/{qrCode}/history', [QRStudioController::class, 'history'])->name('qr.history');
    Route::post('/qr/{qrCode}/rollback/{historyId}', [QRStudioController::class, 'rollback'])->name('qr.rollback');
    Route::put('/qr/{qrCode}/lifecycle', [QRStudioController::class, 'updateLifecycle'])->name('qr.lifecycle.update');
    Route::get('/qr/{qrCode}/export', [QRExportController::class, 'show'])->name('qr.export.show');
    Route::get('/qr/{qrCode}/export/download', [QRExportController::class, 'download'])->name('qr.export.download');
    Route::get('/qr/{qrCode}/export/print-sheet', [QRExportController::class, 'downloadPrintSheet'])->name('qr.export.print-sheet');
    Route::get('/qr/{qrCode}/download-file/{format?}', [QRStudioController::class, 'downloadFile'])->name('qr.download.file');
    Route::put('/qr/{qrCode}/destination', [QRStudioController::class, 'updateDestination'])->name('qr.destination.update');
    Route::patch('/qr/{qrCode}/status', [QRStudioController::class, 'updateStatus'])->name('qr.status.update');
    Route::get('/qr/{link}/preview', [QRCodeController::class, 'preview'])->name('qr.preview');
    Route::get('/qr/{link}/download', [QRCodeController::class, 'download'])->name('qr.download');

    // Reports & CSV Export
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/clicks', [ReportController::class, 'exportClicks'])->name('reports.export.clicks');
    Route::get('/reports/export/links', [ReportController::class, 'exportLinks'])->name('reports.export.links');

    // System Settings & Profile
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [SettingController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings', [SettingController::class, 'updateSettings'])->name('settings.update');
});

// QRMASTER Dynamic QR Code Redirection Engine
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/r/{publicId}', [QRRedirectController::class, 'redirect'])
        ->where('publicId', '[a-zA-Z0-9_\-]+')
        ->name('qr.redirect');

    Route::post('/r/{publicId}/verify', [QRRedirectController::class, 'verifyPassword'])
        ->where('publicId', '[a-zA-Z0-9_\-]+')
        ->name('qr.redirect.verify');
});

// Catch-all Public Short-Link Redirection & Password Verification
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/{slug}', [RedirectController::class, 'show'])
        ->where('slug', '[a-zA-Z0-9_\-]+')
        ->name('redirect');

    Route::post('/{slug}', [RedirectController::class, 'verifyPassword'])
        ->where('slug', '[a-zA-Z0-9_\-]+')
        ->name('redirect.password');
});

