# QRMASTER – Database Schema Architecture

**Database Engine:** MySQL 8.0+  
**Default Character Set:** `utf8mb4`  
**Collation:** `utf8mb4_unicode_ci`  
**Primary Key Strategy:** Auto-incrementing unsigned big integers with companion UUID / Collision-resistant Public CUID/NanoID for external references.

---

## 1. System Foundation Tables (Phase 1)

### `users` (Owner Authentication)
Stores the authorized single owner of the QRMASTER Studio.
| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Inc | Internal identifier |
| `name` | `VARCHAR(255)` | Not Null | Owner display name |
| `email` | `VARCHAR(255)` | Unique, Not Null | Owner login email |
| `password` | `VARCHAR(255)` | Not Null | Bcrypt / Argon2 hashed password |
| `is_active` | `TINYINT(1)` | Default 1 | Status flag (1 = Active, 0 = Inactive) |
| `last_login_at` | `TIMESTAMP` | Nullable | Timestamp of most recent successful login |
| `remember_token` | `VARCHAR(100)` | Nullable | Laravel session remember token |
| `created_at` | `TIMESTAMP` | Nullable | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Nullable | Modification timestamp |

### `sessions` & `cache`
Standard Laravel database-backed session and cache storage tables for single-server high performance.

---

## 2. Core Domain Tables (Phase 2 Architecture)

### `qr_codes`
Central entity representing both Static and Dynamic QR codes.
| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Inc | Internal primary key |
| `uuid` | `CHAR(36)` | Unique, Indexed | Internal immutable UUID |
| `public_id` | `VARCHAR(16)` | Unique, Indexed | Short public redirect identifier (e.g., `ABC123XY`) |
| `name` | `VARCHAR(255)` | Not Null | User-assigned descriptive title |
| `type` | `VARCHAR(50)` | Indexed, Not Null | QR payload type (`url`, `text`, `vcard`, `wifi`, `upi`, etc.) |
| `mode` | `ENUM('static', 'dynamic')`| Indexed, Not Null | Static (embedded) or Dynamic (redirectable) |
| `destination_url` | `TEXT` | Nullable | Target destination for dynamic QR codes |
| `content_payload` | `LONGTEXT` | Nullable | Raw encoded payload for static QR codes |
| `status` | `ENUM('active', 'paused', 'expired', 'archived')` | Default 'active' | Operational status |
| `scan_count` | `BIGINT UNSIGNED` | Default 0 | Cached total scan counter |
| `scan_limit` | `INT UNSIGNED` | Nullable | Optional maximum allowed scans |
| `expires_at` | `TIMESTAMP` | Nullable | Optional automated expiration date |
| `password_hash` | `VARCHAR(255)` | Nullable | Optional password protection for destination |
| `category_id` | `BIGINT UNSIGNED` | Nullable, FK | Reference to `qr_categories.id` |
| `folder_id` | `BIGINT UNSIGNED` | Nullable, FK | Reference to `qr_folders.id` |
| `design_id` | `BIGINT UNSIGNED` | Nullable, FK | Reference to `qr_designs.id` |
| `is_favorite` | `TINYINT(1)` | Default 0 | Starred/favorite flag |
| `created_at` | `TIMESTAMP` | Nullable | Record creation |
| `updated_at` | `TIMESTAMP` | Nullable | Record modification |
| `deleted_at` | `TIMESTAMP` | Nullable | Soft delete timestamp for trash/recovery |

---

### `qr_code_contents`
Normalized structured payload data for complex QR types (vCard, Wi-Fi, Calendar events, UPI, etc.).
| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Inc | Primary key |
| `qr_code_id` | `BIGINT UNSIGNED` | Unique, FK | Cascade delete foreign key to `qr_codes.id` |
| `type` | `VARCHAR(50)` | Not Null | QR type discriminator |
| `fields` | `JSON` | Not Null | Type-specific structured parameters |
| `normalized_payload` | `LONGTEXT` | Not Null | Raw text string rendered into the QR matrix |
| `created_at` | `TIMESTAMP` | Nullable | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Nullable | Modification timestamp |

---

### `qr_designs`
Detailed visual styling, colors, module shapes, corner eyes, logos, and frames.
| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Inc | Primary key |
| `qr_code_id` | `BIGINT UNSIGNED` | Nullable, FK | Associated QR code or NULL if reusable template |
| `foreground_color` | `VARCHAR(20)` | Default '#1e293b' | Hex/RGBA module color |
| `background_color` | `VARCHAR(20)` | Default '#ffffff' | Hex/RGBA background color |
| `transparent_bg` | `TINYINT(1)` | Default 0 | Flag for transparent background |
| `gradient_type` | `VARCHAR(20)` | Nullable | None, linear, or radial gradient |
| `gradient_start` | `VARCHAR(20)` | Nullable | Start gradient color |
| `gradient_end` | `VARCHAR(20)` | Nullable | End gradient color |
| `module_shape` | `VARCHAR(30)` | Default 'square' | Module shape (`square`, `rounded`, `dots`, `diamond`) |
| `eye_shape` | `VARCHAR(30)` | Default 'square' | Corner eye style (`square`, `rounded`, `circle`) |
| `eye_color` | `VARCHAR(20)` | Nullable | Optional distinct color for corner eyes |
| `logo_path` | `VARCHAR(500)` | Nullable | Stored path of custom embedded logo |
| `logo_size_percent` | `TINYINT UNSIGNED` | Default 20 | Center logo scale percentage (10% - 30%) |
| `frame_type` | `VARCHAR(50)` | Default 'none' | Frame style (`none`, `scan_me`, `card`, `banner`) |
| `frame_text` | `VARCHAR(100)` | Nullable | Call-to-action text (e.g. "SCAN ME") |
| `frame_color` | `VARCHAR(20)` | Nullable | Frame text color |
| `frame_bg_color` | `VARCHAR(20)` | Nullable | Frame banner background color |
| `error_correction` | `CHAR(1)` | Default 'M' | Error correction level (`L`, `M`, `Q`, `H`) |
| `margin` | `TINYINT UNSIGNED` | Default 2 | Quiet zone margin around modules |
| `created_at` | `TIMESTAMP` | Nullable | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Nullable | Modification timestamp |

---

### `qr_categories`, `qr_folders`, `qr_tags` & `qr_code_tag`
Organization taxonomy enabling categories, nested folders, and multi-tag filtering.
| Table | Key Columns | Purpose |
| :--- | :--- | :--- |
| `qr_categories` | `id`, `name`, `slug`, `icon`, `color`, `sort_order` | High-level categorization (Marketing, Personal, Business, Social) |
| `qr_folders` | `id`, `parent_id`, `name`, `slug`, `color`, `sort_order` | Hierarchical directory tree for organizing QR codes |
| `qr_tags` | `id`, `name`, `slug`, `color` | Flexible keyword tags |
| `qr_code_tag` | `qr_code_id`, `tag_id` | Many-to-many pivot relationship |

---

### `qr_scans` (Privacy-Conscious Analytics)
Event log capturing scans of dynamic QR codes.
| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Inc | Primary key |
| `qr_code_id` | `BIGINT UNSIGNED` | Indexed, FK | Foreign key to `qr_codes.id` |
| `scanned_at` | `TIMESTAMP` | Indexed, Not Null | Scan occurrence timestamp |
| `visitor_hash` | `CHAR(64)` | Indexed, Not Null | SHA-256 HMAC of visitor identifier for unique scan estimation |
| `device_category` | `VARCHAR(30)` | Nullable | `desktop`, `mobile`, `tablet`, `bot` |
| `browser` | `VARCHAR(50)` | Nullable | Client browser family |
| `os` | `VARCHAR(50)` | Nullable | Client operating system |
| `country_code` | `CHAR(2)` | Nullable | ISO 3166-1 alpha-2 country code |
| `city` | `VARCHAR(100)` | Nullable | Approximate city location |
| `referrer_domain` | `VARCHAR(255)` | Nullable | Sanitized referrer domain |
| `is_unique` | `TINYINT(1)` | Default 0 | Flag indicating first scan by this visitor |
| `created_at` | `TIMESTAMP` | Nullable | Record creation timestamp |

---

### `qr_redirect_histories`
Audit log tracking changes made to dynamic QR code destinations.
| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Inc | Primary key |
| `qr_code_id` | `BIGINT UNSIGNED` | Indexed, FK | Reference to `qr_codes.id` |
| `previous_destination`| `TEXT` | Nullable | Prior target URL |
| `new_destination` | `TEXT` | Not Null | Updated target URL |
| `changed_at` | `TIMESTAMP` | Not Null | Change event timestamp |

---

### `uploaded_files`
Secure file registry for file-based QR codes (PDFs, menus, docs, images).
| Column | Type | Attributes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Inc | Primary key |
| `qr_code_id` | `BIGINT UNSIGNED` | Nullable, FK | Associated QR code |
| `original_name` | `VARCHAR(255)` | Not Null | User's original uploaded filename |
| `storage_path` | `VARCHAR(500)` | Not Null | Internal isolated storage path |
| `disk` | `VARCHAR(50)` | Default 'public' | Filesystem storage disk |
| `mime_type` | `VARCHAR(100)` | Not Null | MIME type |
| `file_size_bytes` | `BIGINT UNSIGNED` | Not Null | File size in bytes |
| `sha256_hash` | `CHAR(64)` | Indexed, Not Null | Integrity and deduplication hash |
| `download_count` | `BIGINT UNSIGNED` | Default 0 | Download access counter |
| `created_at` | `TIMESTAMP` | Nullable | Upload timestamp |
| `updated_at` | `TIMESTAMP` | Nullable | Modification timestamp |

---

### `application_settings` & `backups`
System operational configuration and backup history records.
| Table | Key Columns | Purpose |
| :--- | :--- | :--- |
| `application_settings`| `key`, `value`, `type`, `group`, `is_encrypted` | Key-value settings store |
| `backups` | `id`, `filename`, `disk`, `size_bytes`, `type`, `status`, `created_at` | Archive and snapshot management |
