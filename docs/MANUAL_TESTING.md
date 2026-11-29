# MemoryWall — Phase 4 Manual Test Plan

This manual test plan covers the Phase 4 foundation, database, QR/visitor entry, upload, consent, and idempotency flows on Windows XAMPP (PHP 8.1+, MariaDB/MySQL, PDO).

## Running Automated Test Scripts Safely
All test scripts in `tests/` include `includes/test_guard.php` and `tests/.htaccess`, which block direct HTTP access in production deployments (`403 Forbidden`). Run automated test scripts via the CLI:
```bash
php tests/db_connection_test.php
php tests/security_helpers_test.php
php tests/storage_foundation_test.php
php tests/album_relationship_test.php
php tests/phase4_verification_test.php
php tests/upload_consent_idempotency_test.php
```
*(In local XAMPP only, if you intentionally want browser access from `127.0.0.1`/`::1`, `includes/test_guard.php` also requires removing/adjusting `tests/.htaccess` and explicitly setting `'enable_web_tests' => true` in `config/app.local.php` — never enable this in production.)*

---

## Test 1: Database Connection & Approved 11-Table Schema
* **Target:** `tests/db_connection_test.php`
* **Preconditions:** MySQL is running in XAMPP, `config/db.local.php` is configured, and `database/schema.sql` (or `database/migrations/001_add_albums_and_photo_action_logs.sql` on older 10-table databases) has been applied to `memorywall_db`.
* **Steps:**
  1. Run `php tests/db_connection_test.php`.
  2. Inspect the output for connected database name, session timezone, connection charset, and table list.
* **Expected Result:** Displays `PASSED`, connected database `memorywall_db`, session timezone `+00:00`, connection charset `utf8mb4`, and all **11 core tables**: `visitors`, `admins`, `events`, `albums`, `photos`, `event_photo_associations`, `upload_requests`, `upload_request_items`, `slideshow_settings`, `slideshow_displays`, `photo_action_logs` (plus `_archived_action_logs` and `_migration_invalid_album_associations` if upgraded via `001_add_albums_and_photo_action_logs.sql`).

## Test 2: Album & Composite Foreign Key Relationships
* **Target:** `tests/album_relationship_test.php`
* **Preconditions:** Live `memorywall_db` with the 11 core tables applied.
* **Steps:**
  1. Run `php tests/album_relationship_test.php`.
* **Expected Result:** Displays `MemoryWall Album & Composite FK Relationship Test: PASSED`, verifying same-event album association succeeds, cross-event `album_id` assignment is rejected both server-side and by `fk_epa_event_album`, and `mw_delete_album_safely()` detaches `album_id = NULL` while preserving `event_id` and photo associations.

## Test 3: Session, CSRF, Validation & Escaping Helpers
* **Target:** `tests/security_helpers_test.php`
* **Steps:**
  1. Run `php tests/security_helpers_test.php`.
* **Expected Result:** Displays `MemoryWall Security & Helpers Test: PASSED` with active session status and `UTC` default timezone.

## Test 4: Private Storage Path Validation & Writability Probes
* **Target:** `tests/storage_foundation_test.php` and `C:\xampp\storage_private\MemoryWall` (`photos`, `temp`, `quarantine`)
* **Preconditions:** `C:\xampp\storage_private\MemoryWall\photos`, `temp`, and `quarantine` exist outside the web root and are writable.
* **Steps:**
  1. Run `php tests/storage_foundation_test.php`.
* **Expected Result:** Displays `MemoryWall Private Storage Foundation Test: PASSED`, rejects relative/web-root/traversal/disallowed paths, and cleans up all `.mw_write_probe_*` temporary files.

## Test 5: Phase 4 Helpers, Production Test Guard & QR SVG Generation
* **Target:** `tests/phase4_verification_test.php` and `vendor/autoload.php` (`endroid/qr-code`)
* **Steps:**
  1. Run `php tests/phase4_verification_test.php`.
  2. Note the explicit separation between **QR SVG markup generation** (`[PASS]`) and **QR image decoding** (`[SKIPPED]` unless a rasterizer + QR decoder library is installed).
* **Expected Result:** All helper, base URL, production test-guard, and SVG generation assertions pass without claiming QR decoding passed when no decoder is present.

## Test 6: Admin Event Creation, QR Display, Token Regeneration & Visitor QR Entry
* **Targets:** `admin/login.php`, `admin/create_event.php`, `admin/events.php`, `visitor/dashboard.php`
* **Steps:**
  1. Provision an admin via `php bin/provision_admin.php <admin_username>` (if not already created) and log in at `admin/login.php`.
  2. Create an `active` event in `admin/create_event.php`; verify the event name, visitor access link, Copy Link button, visitor instructions, scannable QR image, and one-time raw tokens appear.
  3. Open the visitor access link on a phone (with `config/app.local.php` `base_url` set to your PC's LAN IP) or in another browser while logged out; verify it prompts visitor login/registration and then automatically verifies the event on `visitor/dashboard.php`.
  4. Verify invalid tokens and non-active events (`draft`, `paused`, `ended`) are rejected by `visitor/dashboard.php`.
  5. On `admin/events.php`, click **Regenerate Link & QR** for the event and confirm; verify the new link/QR is shown once and the previous visitor link/QR is immediately rejected.

## Test 7: Visitor Photo Upload, Consent, Reuse & Idempotency
* **Targets:** `visitor/upload.php` and `tests/upload_consent_idempotency_test.php`
* **Steps:**
  1. Run `php tests/upload_consent_idempotency_test.php`.
  2. Manually test in `visitor/upload.php`: submit without consent (rejected), submit an invalid non-image file (rejected), submit valid images with consent (saved privately outside web root), and resubmit the same batch/request ID (idempotent without duplicate `photos` rows).
* **Expected Result:** Displays `MemoryWall Upload, Consent & Idempotency Test: PASSED` (or reports `[SKIPPED]` if the local web server is not running for the HTTP portion), and confirms event-specific consent isolation and idempotency invariants hold.
