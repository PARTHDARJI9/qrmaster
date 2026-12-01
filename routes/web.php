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
use App\Http\Controllers\SecureSharingController;
use App\Http\Controllers\SecureShareViewerController;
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
    Route::get('/two-factor-challenge', [LoginController::class, 'showTwoFactorChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [LoginController::class, 'verifyTwoFactorChallenge'])->name('two-factor.verify');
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

    // Secure Personal Document Sharing & Rotating QR Module
    Route::get('/secure-sharing', [SecureSharingController::class, 'index'])->name('secure-sharing.index');
    Route::post('/secure-sharing/upload', [SecureSharingController::class, 'storeUpload'])->name('secure-sharing.upload');
    Route::post('/secure-sharing/import-url', [SecureSharingController::class, 'importFromUrl'])->name('secure-sharing.import-url');
    Route::post('/secure-sharing/{document}/rotate', [SecureSharingController::class, 'rotateQr'])->name('secure-sharing.rotate');
    Route::put('/secure-sharing/{document}/settings', [SecureSharingController::class, 'updateSettings'])->name('secure-sharing.settings');
    Route::post('/secure-sharing/{document}/resume', [SecureSharingController::class, 'startOrResume'])->name('secure-sharing.resume');
    Route::post('/secure-sharing/{document}/pause', [SecureSharingController::class, 'pause'])->name('secure-sharing.pause');
    Route::post('/secure-sharing/{document}/revoke', [SecureSharingController::class, 'revoke'])->name('secure-sharing.revoke');
    Route::post('/secure-sharing/{document}/replace', [SecureSharingController::class, 'replaceFile'])->name('secure-sharing.replace');
    Route::get('/secure-sharing/{document}/owner-preview', [SecureSharingController::class, 'ownerPreview'])->name('secure-sharing.owner-preview');
    Route::delete('/secure-sharing/{document}', [SecureSharingController::class, 'destroy'])->name('secure-sharing.destroy');

    // System Settings & Profile
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [SettingController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings', [SettingController::class, 'updateSettings'])->name('settings.update');
    Route::post('/settings/two-factor/confirm', [SettingController::class, 'confirmTwoFactor'])->name('settings.two-factor.confirm');
    Route::post('/settings/two-factor/recovery', [SettingController::class, 'regenerateRecoveryCodes'])->name('settings.two-factor.recovery');
    Route::delete('/settings/two-factor', [SettingController::class, 'disableTwoFactor'])->name('settings.two-factor.disable');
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

// Secure Temporary Document Viewer & Rotating QR Scanner (Public Protected Routes)
Route::middleware('throttle:60,1')->prefix('secure-share')->group(function () {
    Route::get('/view/{viewerUuid}', [SecureShareViewerController::class, 'viewer'])
        ->whereUuid('viewerUuid')
        ->name('secure-share.viewer');

    Route::post('/view/{viewerUuid}/unlock', [SecureShareViewerController::class, 'unlock'])
        ->whereUuid('viewerUuid')
        ->middleware('throttle:10,1')
        ->name('secure-share.unlock');

    Route::get('/view/{viewerUuid}/stream', [SecureShareViewerController::class, 'stream'])
        ->whereUuid('viewerUuid')
        ->name('secure-share.stream');

    Route::get('/{token}', [SecureShareViewerController::class, 'scan'])
        ->where('token', '[a-fA-F0-9]{32,128}')
        ->name('secure-share.scan');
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

