<?php

namespace App\Http\Controllers;

use App\Models\SecureDocument;
use App\Models\SecureDocumentAccess;
use App\Models\SecureQRToken;
use App\Models\SecureSharingSession;
use App\Services\QR\SecureDocumentStorageService;
use App\Services\QR\SecureSharingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SecureSharingController extends Controller
{
    public function __construct(
        protected SecureDocumentStorageService $storageService,
        protected SecureSharingService $sharingService
    ) {
    }

    /**
     * Display the Secure Personal Sharing management & live rotating QR dashboard.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SecureDocument::class);

        $documents = SecureDocument::with(['activeSession'])
            ->withCount('accesses')
            ->latest('id')
            ->get();

        $selectedUuid = $request->query('doc');
        $selectedDocument = $selectedUuid
            ? $documents->firstWhere('public_uuid', $selectedUuid)
            : $documents->first();

        if ($selectedDocument) {
            Gate::authorize('view', $selectedDocument);
        }

        $activeQr = null;
        $selectedAccesses = collect();
        $cardQrPreviews = [];

        foreach ($documents as $docItem) {
            $docSession = $docItem->activeSession;
            if (! $docSession) {
                $docSession = $this->sharingService->createSession($docItem);
                $docItem->setRelation('activeSession', $docSession);
            }
            if ($docItem->status === 'active' && $docSession->status === 'active') {
                $previewState = $this->sharingService->getOwnerQrStatus($docSession);
                $cardQrPreviews[$docItem->id] = $previewState;
                if ($selectedDocument && $selectedDocument->id === $docItem->id) {
                    $activeQr = $previewState;
                }
            } elseif ($selectedDocument && $selectedDocument->id === $docItem->id) {
                $activeQr = $this->sharingService->getOwnerQrStatus($docSession);
            }
        }

        if ($selectedDocument) {
            $selectedAccesses = SecureDocumentAccess::where('secure_document_id', $selectedDocument->id)
                ->orderByDesc('accessed_at')
                ->take(20)
                ->get();
        }

        $stats = [
            'total_documents' => SecureDocument::count(),
            'active_sessions' => SecureSharingSession::where('status', 'active')
                ->whereNull('revoked_at')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->count(),
            'expired_tokens' => SecureQRToken::where(function ($q) {
                $q->whereNotNull('revoked_at')->orWhere('expires_at', '<=', now());
            })->count(),
            'total_views' => SecureDocumentAccess::whereIn('access_result', ['valid_scan', 'document_viewed', 'document_downloaded'])->count(),
        ];

        $accessAnalytics = [
            'valid_scans' => SecureDocumentAccess::where('access_result', 'valid_scan')->count(),
            'expired_attempts' => SecureDocumentAccess::whereIn('access_result', ['expired_qr', 'session_expired'])->count(),
            'unauthorized_attempts' => SecureDocumentAccess::whereIn('access_result', ['unauthorized', 'invalid_qr', 'revoked_qr', 'password_failed'])->count(),
            'document_views' => SecureDocumentAccess::whereIn('access_result', ['document_viewed', 'document_downloaded'])->count(),
        ];

        $historyScope = $request->query('history') === 'selected' && $selectedDocument ? 'selected' : 'all';
        $recentActivity = SecureDocumentAccess::with('document')
            ->when($historyScope === 'selected' && $selectedDocument, fn ($q) => $q->where('secure_document_id', $selectedDocument->id))
            ->orderByDesc('accessed_at')
            ->take(20)
            ->get();

        return view('secure-sharing.index', compact(
            'documents',
            'selectedDocument',
            'activeQr',
            'cardQrPreviews',
            'selectedAccesses',
            'stats',
            'accessAnalytics',
            'historyScope',
            'recentActivity'
        ));
    }

    /**
     * Option A: Upload file directly to private storage and generate rotating QR.
     */
    public function storeUpload(Request $request): RedirectResponse
    {
        Gate::authorize('create', SecureDocument::class);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'document' => ['required', 'file', 'max:15360', 'mimes:jpg,jpeg,png,webp,pdf,txt,csv,doc,docx,xls,xlsx,ppt,pptx'],
            'token_lifetime_seconds' => ['nullable', 'integer', 'in:60,180,300,600,900'],
            'max_scans_preset' => ['nullable', 'string', 'in:unlimited,1,5,10,custom'],
            'max_scans_custom' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'access_mode' => ['nullable', 'string', 'in:view_only,allow_download'],
            'viewer_session_lifetime_seconds' => ['nullable', 'integer', 'in:60,300,600,900'],
            'password' => ['nullable', 'string', 'min:4', 'max:100'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        try {
            $document = $this->storageService->storeUpload(
                $request->file('document'),
                $validated['title'] ?? null,
                $request->user()
            );

            $maxScans = $this->resolveMaxScans($validated);
            $this->sharingService->createSessionAndInitialQr($document, [
                'token_lifetime_seconds' => $validated['token_lifetime_seconds'] ?? 300,
                'max_scans' => $maxScans,
                'access_mode' => $validated['access_mode'] ?? 'view_only',
                'viewer_session_lifetime_seconds' => $validated['viewer_session_lifetime_seconds'] ?? 300,
                'password' => $validated['password'] ?? null,
                'expires_at' => $validated['expires_at'] ?? null,
            ]);

            return redirect()
                ->route('secure-sharing.index', ['doc' => $document->public_uuid])
                ->with('success', 'Document uploaded privately & 5-minute rotating QR generated!');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Option B: Import supported document from external URL with full SSRF protection.
     */
    public function importFromUrl(Request $request): RedirectResponse
    {
        Gate::authorize('create', SecureDocument::class);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'source_url' => ['required', 'url', 'max:2048'],
            'token_lifetime_seconds' => ['nullable', 'integer', 'in:60,180,300,600,900'],
            'max_scans_preset' => ['nullable', 'string', 'in:unlimited,1,5,10,custom'],
            'max_scans_custom' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'access_mode' => ['nullable', 'string', 'in:view_only,allow_download'],
            'viewer_session_lifetime_seconds' => ['nullable', 'integer', 'in:60,300,600,900'],
            'password' => ['nullable', 'string', 'min:4', 'max:100'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        try {
            $document = $this->storageService->importFromUrl(
                $validated['source_url'],
                $validated['title'] ?? null,
                $request->user()
            );

            $maxScans = $this->resolveMaxScans($validated);
            $this->sharingService->createSessionAndInitialQr($document, [
                'token_lifetime_seconds' => $validated['token_lifetime_seconds'] ?? 300,
                'max_scans' => $maxScans,
                'access_mode' => $validated['access_mode'] ?? 'view_only',
                'viewer_session_lifetime_seconds' => $validated['viewer_session_lifetime_seconds'] ?? 300,
                'password' => $validated['password'] ?? null,
                'expires_at' => $validated['expires_at'] ?? null,
            ]);

            return redirect()
                ->route('secure-sharing.index', ['doc' => $document->public_uuid])
                ->with('success', 'Document securely downloaded to private vault & temporary QR generated!');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', 'URL import rejected: ' . $e->getMessage());
        }
    }

    /**
     * AJAX status / rotation endpoint (returns current valid QR or atomically rotates if expired/forced).
     */
    public function rotateQr(Request $request, SecureDocument $document): JsonResponse
    {
        Gate::authorize('update', $document);

        $session = $document->activeSession ?? $this->sharingService->createSession($document);
        $force = $request->boolean('force', false);

        $qrData = $this->sharingService->rotateToken($session, $force);

        $recentAccesses = SecureDocumentAccess::where('secure_document_id', $document->id)
            ->orderByDesc('accessed_at')
            ->take(15)
            ->get()
            ->map(fn (SecureDocumentAccess $row) => [
                'id' => $row->id,
                'access_result' => $row->access_result,
                'token_identifier' => $row->token_identifier ?: '-',
                'device_category' => ucfirst($row->device_category ?: 'Other'),
                'browser' => $row->browser ?: 'Unknown',
                'location' => trim(implode(', ', array_filter([$row->city, $row->region, $row->country_code]))) ?: 'Private / Local',
                'time_ago' => $row->accessed_at?->diffForHumans() ?? 'Just now',
                'exact_time' => $row->accessed_at?->format('M d, H:i:s') ?? '',
            ])
            ->values();

        return response()->json([
            'qr' => $qrData,
            'document_status' => $document->fresh()->status,
            'accesses' => $recentAccesses,
        ], 200, ['Cache-Control' => 'no-store, no-cache, must-revalidate']);
    }

    public function updateSettings(Request $request, SecureDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document);

        $validated = $request->validate([
            'token_lifetime_seconds' => ['required', 'integer', 'in:60,180,300,600,900'],
            'max_scans_preset' => ['required', 'string', 'in:unlimited,1,5,10,custom'],
            'max_scans_custom' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'access_mode' => ['required', 'string', 'in:view_only,allow_download'],
            'viewer_session_lifetime_seconds' => ['required', 'integer', 'in:60,300,600,900'],
            'password' => ['nullable', 'string', 'min:4', 'max:100'],
            'clear_password' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $session = $document->activeSession ?? $this->sharingService->createSession($document);
        $maxScans = $this->resolveMaxScans($validated);

        $this->sharingService->updateSettings($session, [
            'token_lifetime_seconds' => (int) $validated['token_lifetime_seconds'],
            'max_scans' => $maxScans,
            'access_mode' => $validated['access_mode'],
            'viewer_session_lifetime_seconds' => (int) $validated['viewer_session_lifetime_seconds'],
            'password' => $validated['password'] ?? null,
            'clear_password' => (bool) ($validated['clear_password'] ?? false),
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        // Rotate token cleanly so updated lifetime applies immediately
        if ($session->fresh()->status === 'active') {
            $this->sharingService->rotateToken($session->fresh(), true);
        }

        return redirect()
            ->route('secure-sharing.index', ['doc' => $document->public_uuid])
            ->with('success', 'Security controls updated & active QR refreshed.');
    }

    public function startOrResume(SecureDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document);

        $session = $document->activeSession ?? $this->sharingService->createSession($document);
        $this->sharingService->resumeSession($session);

        return redirect()
            ->route('secure-sharing.index', ['doc' => $document->public_uuid])
            ->with('success', 'Document sharing started with a fresh rotating QR code.');
    }

    public function pause(SecureDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document);

        if ($session = $document->activeSession) {
            $this->sharingService->pauseSession($session);
        }

        return redirect()
            ->route('secure-sharing.index', ['doc' => $document->public_uuid])
            ->with('success', 'Sharing paused and current QR tokens revoked.');
    }

    public function revoke(SecureDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document);

        if ($session = $document->activeSession) {
            $this->sharingService->revokeSession($session);
        }

        return redirect()
            ->route('secure-sharing.index', ['doc' => $document->public_uuid])
            ->with('success', 'Access revoked immediately. All QR tokens and viewer sessions are invalid.');
    }

    public function replaceFile(Request $request, SecureDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document);

        $request->validate([
            'replacement_file' => ['required', 'file', 'max:15360', 'mimes:jpg,jpeg,png,webp,pdf,txt,csv,doc,docx,xls,xlsx,ppt,pptx'],
        ]);

        try {
            $this->storageService->replaceDocumentFile($document, $request->file('replacement_file'));
            if ($session = $document->activeSession) {
                if ($session->status === 'active') {
                    $this->sharingService->rotateToken($session, true);
                }
            }

            return redirect()
                ->route('secure-sharing.index', ['doc' => $document->public_uuid])
                ->with('success', 'Document file replaced in private storage and QR rotated.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(SecureDocument $document): RedirectResponse
    {
        Gate::authorize('delete', $document);

        $this->sharingService->deleteDocument($document);

        return redirect()
            ->route('secure-sharing.index')
            ->with('success', 'Document permanently removed from private vault and all sessions revoked.');
    }

    /**
     * Authenticated owner-only stream for dashboard preview thumbnails (never exposed to guests).
     */
    public function ownerPreview(SecureDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        return $this->storageService->streamDocument($document, false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resolveMaxScans(array $data): ?int
    {
        $preset = $data['max_scans_preset'] ?? 'unlimited';

        return match ($preset) {
            '1' => 1,
            '5' => 5,
            '10' => 10,
            'custom' => isset($data['max_scans_custom']) ? max(1, (int) $data['max_scans_custom']) : null,
            default => null,
        };
    }
}
