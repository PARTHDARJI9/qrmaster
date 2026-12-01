# QRMASTER – Database Schema Architecture

Refer also to [SCHEMA.md](SCHEMA.md) for Phases 1–8 core tables. Below is the complete specification for **Secure Personal Document Sharing & Rotating QR** (`database/migrations/2026_12_01_100001_create_secure_sharing_tables.php`) and recent extensions.

---

## Secure Personal Sharing Tables

### 1. `secure_documents`
Stores metadata for privately stored personal images and documents (physical binaries live exclusively on the isolated `local` private disk `storage/app/private/secure-sharing/...`).

| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Inc | Internal key (never exposed publicly) |
| `user_id` | `BIGINT UNSIGNED` | Nullable FK -> `users.id` | Authorized owner |
| `public_uuid` | `CHAR(36)` | Unique | Non-sequential owner workspace identifier |
| `title` | `VARCHAR(255)` | Not Null | Document display title |
| `original_filename` | `VARCHAR(255)` | Not Null | Sanitized original uploaded filename |
| `storage_identifier` | `CHAR(36)` | Unique | Random internal UUID storage stem |
| `storage_disk` | `VARCHAR(30)` | Default `'local'` | Private filesystem disk |
| `storage_path` | `VARCHAR(500)` | Not Null | Isolated private path (`secure-sharing/Y/m/{uuid}.{ext}`) |
| `mime_type` | `VARCHAR(120)` | Not Null | Actual byte-verified MIME type (`finfo`) |
| `extension` | `VARCHAR(20)` | Not Null | Verified extension |
| `file_size_bytes` | `BIGINT UNSIGNED` | Not Null | File size in bytes |
| `sha256_checksum` | `CHAR(64)` | Indexed | Integrity digest of file contents |
| `source_type` | `VARCHAR(20)` | Default `'upload'` | `'upload'` or `'url'` |
| `source_url_hash` | `CHAR(64)` | Nullable | SHA-256 digest of imported URL (raw external URL never placed in QR) |
| `status` | `VARCHAR(30)` | Indexed, Default `'active'` | `active`, `paused`, `revoked`, `expired` |
| `uploaded_at` | `TIMESTAMP` | Not Null | Upload timestamp |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | Nullable | Audit & soft delete timestamps |

---

### 2. `secure_sharing_sessions`
Controls lifetime, scan limits, view/download permissions, password protection, and independent viewer session expiration.

| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK | Primary key |
| `secure_document_id` | `BIGINT UNSIGNED` | FK -> `secure_documents.id` | Cascade on delete |
| `session_uuid` | `CHAR(36)` | Unique | Non-sequential session UUID |
| `status` | `VARCHAR(30)` | Indexed | `active`, `paused`, `revoked`, `expired` |
| `token_lifetime_seconds` | `INT UNSIGNED` | Default `300` | QR rotation interval (`60, 180, 300, 600, 900`) |
| `max_scans` | `INT UNSIGNED` | Nullable | Null = unlimited during validity |
| `scans_used` | `INT UNSIGNED` | Default `0` | Atomically incremented scan counter |
| `access_mode` | `VARCHAR(30)` | Default `'view_only'` | `view_only` or `allow_download` |
| `password_hash` | `VARCHAR(255)` | Nullable | Optional bcrypt/argon password hash |
| `viewer_session_lifetime_seconds` | `INT UNSIGNED` | Default `300` | Independent viewer session TTL (`60, 300, 600, 900`) |
| `expires_at` | `TIMESTAMP` | Indexed, Nullable | Optional overall sharing expiration |
| `revoked_at` | `TIMESTAMP` | Indexed, Nullable | Immediate revocation timestamp |
| `last_rotated_at` | `TIMESTAMP` | Nullable | Last QR token rotation time |

---

### 3. `secure_qr_tokens`
Cryptographically hashed rotating QR tokens (plaintext tokens are **never** persisted in DB).

| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK | Primary key |
| `sharing_session_id` | `BIGINT UNSIGNED` | FK -> `secure_sharing_sessions.id` | Parent sharing session |
| `token_hash` | `CHAR(64)` | Unique | SHA-256 hash of 256-bit random token |
| `token_identifier` | `VARCHAR(16)` | Indexed | Safe non-secret identifier for audit UI |
| `scans_count` | `INT UNSIGNED` | Default `0` | Scans served by this token |
| `issued_at` | `TIMESTAMP` | Not Null | Issuance time |
| `expires_at` | `TIMESTAMP` | Indexed | Server-enforced expiration timestamp |
| `revoked_at` | `TIMESTAMP` | Indexed, Nullable | Populated immediately on rotation/pause/revoke |

---

### 4. `secure_viewer_sessions`
Independent authorized viewing sessions issued after scanning a valid QR token.

| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK | Primary key |
| `viewer_uuid` | `CHAR(36)` | Unique | Viewer route UUID |
| `secure_document_id` | `BIGINT UNSIGNED` | FK | Associated document |
| `sharing_session_id` | `BIGINT UNSIGNED` | FK | Associated sharing session |
| `qr_token_id` | `BIGINT UNSIGNED` | Nullable FK | Originating token ID |
| `session_token_hash` | `CHAR(64)` | Unique | SHA-256 hash of HttpOnly viewer cookie |
| `visitor_ip_hash` | `CHAR(64)` | Not Null | Salted HMAC-SHA256 IP hash |
| `password_verified` | `BOOLEAN` | Default `false` | Unlocked state for password-protected shares |
| `authorized_at` | `TIMESTAMP` | Not Null | Grant timestamp |
| `expires_at` | `TIMESTAMP` | Indexed | Server-enforced viewer expiration |
| `revoked_at` | `TIMESTAMP` | Indexed, Nullable | Revoked immediately if owner revokes document |
| `last_accessed_at` | `TIMESTAMP` | Nullable | Last active stream timestamp |

---

### 5. `secure_document_accesses`
Privacy-preserving access & audit analytics (no raw IPs stored).

| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK | Primary key |
| `secure_document_id` / `sharing_session_id` / `qr_token_id` | Foreign Keys | Nullable/Cascade | Event linkage |
| `token_identifier` | `VARCHAR(20)` | Indexed, Nullable | Token fingerprint (`token_identifier`) |
| `accessed_at` | `TIMESTAMP` | Indexed | Access event timestamp |
| `ip_hash` | `CHAR(64)` | Not Null | HMAC-SHA256 salted hash |
| `country_code` / `region` / `city` | `VARCHAR` | Nullable | Approximate GeoIP state/city/country |
| `device_category` / `os` / `browser` | `VARCHAR` | Nullable | Client device classification |
| `access_result` | `VARCHAR(40)` | Indexed | `valid_scan`, `expired_qr`, `revoked_qr`, `invalid_qr`, `paused_qr`, `limit_reached`, `unauthorized`, `password_required`, `password_failed`, `document_viewed`, `document_downloaded`, `session_expired` |

---

## Geographic Analytics Extension (`qr_scans`)
- Added nullable indexed `region` (`VARCHAR(100)`) column after `country_code` in `qr_scans` (`2026_12_01_000001_add_region_to_qr_scans_table.php`) for India State & City analytics.
