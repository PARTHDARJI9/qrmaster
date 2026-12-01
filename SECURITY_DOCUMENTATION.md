# QRMASTER – Security Architecture & Controls Documentation

## 1. Authentication & Authorization
- **Single-Owner Perimeter:** Public registration returns HTTP `404`. Login endpoints enforce strict rate limiting.
- **Policies (`App\Policies\SecureDocumentPolicy`):** Every owner management action on `/secure-sharing/*` enforces `Gate::authorize(...)` against active owner credentials.
- **CSRF Protection:** All state-changing POST/PUT/DELETE routes enforce Laravel CSRF verification.

## 2. Secure Personal Document Sharing & Rotating QR Security

### Cryptographic Tokens & Hashing
- **Entropy:** Each temporary QR token is generated using `bin2hex(random_bytes(32))` (256 bits of CSPRNG randomness).
- **Zero Plaintext DB Persistence:** Only `hash('sha256', $plainToken)` (`token_hash`) and a non-secret 12-char `token_identifier` are saved in `secure_qr_tokens`.
- **Encrypted Owner Preview Cache:** The owner's live preview payload is temporarily held using Laravel's `Crypt::encryptString()` cache with TTL strictly bound to `expires_at`, and cleared immediately upon rotation, pause, or revocation.

### Server-Side Rotation & Concurrency Safety
- Default QR rotation interval: **300 seconds (5 minutes)** (configurable: 1m, 3m, 5m, 10m, 15m).
- **Atomic Rotation (`Cache::lock` + `DB::transaction`):** Concurrent polling from multiple tabs acquires a distributed cache lock (`secure_share_rotate_{id}`) and verifies inside the database transaction whether an active unrevoked token already exists — preventing duplicate active tokens or race-condition double rotations.
- **Independent Server Validation:** Browser countdowns are strictly visual; `GET /secure-share/{token}` independently checks `revoked_at`, `expires_at > now()`, document/session status, and atomic conditional `scans_used < max_scans`.

### Independent Viewer Sessions & Private File Streaming
- Valid QR scans issue a separate `SecureViewerSession` backed by a 256-bit secret stored **hashed (SHA-256)** in DB and transmitted inside an `HttpOnly`, `SameSite=Lax` cookie scoped strictly to `/secure-share`.
- Viewer session expiration (`1m`, `5m`, `10m`, `15m`) is enforced independently of QR token expiration.
- **Owner Revocation (`POST /secure-sharing/{doc}/revoke`):** Atomically sets `revoked_at = now()` on the sharing session, all `secure_qr_tokens`, **and** all active `secure_viewer_sessions`.
- **Private Storage (`storage/app/private/secure-sharing/`):** Files are stored exclusively on the non-public `local` disk with UUID filenames. Physical storage paths are never exposed in URLs or API responses.
- **Protected Streaming Headers:**
  - `Cache-Control: no-store, no-cache, must-revalidate, private`
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: SAMEORIGIN`
  - `Cross-Origin-Resource-Policy: same-origin`
  - `Content-Disposition: inline` only for supported raster images/PDF/text; `?download=1` is blocked with HTTP `403` when `access_mode === 'view_only'`.
- *Honest Threat Disclosure:* View-only deterrence controls (no download buttons, disabled context menu) cannot prevent physical camera photographs or OS-level screen captures.

### Upload Validation & SSRF Prevention (`SecureDocumentStorageService`)
- **Upload Inspection:** Validates real magic-byte MIME (`finfo_file` + OpenXML ZIP sniffing) against extension allowlist, blocks dangerous/executable extensions (`.php`, `.html`, `.svg`, `.js`, `.exe`, etc.), enforces configurable max size (15 MB default), and computes SHA-256 checksums.
- **URL Import SSRF Guard (`importFromUrl`):**
  - Permits strictly `http` / `https` on ports `80` / `443` with no embedded credentials.
  - Blocks `localhost`, `.local`, `.internal`, `metadata.google.internal`, and any literal or DNS-resolved private, loopback, link-local (`169.254.0.0/16`), CGNAT (`100.64.0.0/10`), or reserved IPv4/IPv6 ranges.
  - Disables automatic HTTP redirects (`withoutRedirecting()`) and manually inspects **every redirect hop** (up to 3 hops) before connecting.
  - Saves remote bytes locally in private storage; untrusted URLs are never placed in the QR code.

### Rate Limiting & Privacy Telemetry
- Public QR scanning throttled at `60/min`; password verification throttled at `10/min`.
- Visitor telemetry hashes IPs via HMAC-SHA256 (`VisitorService::hashIpAddress`) — raw visitor IPs are never persisted in `qr_scans` or `secure_document_accesses`.
