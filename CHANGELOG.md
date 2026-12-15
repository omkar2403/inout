# Changelog

All notable changes made to the **In Out Management System** during the modernization and security hardening effort are documented below.

---

## [v7.0.0] — 2026-12-15

### Security
- **Webroot Hardening** (`.htaccess`): Disabled directory listings (`Options -Indexes`), blocked direct HTTP access to `DB/`, `cli/`, `context/`, `functions/`, `src/`, `tests/`, `vendor/`, `.git/`, `.github/`, `composer.json`, and `.sql`/`.md`/`.txt`/`.bak`/`.log`/`.ini`/`.example`/`.yml`/`.yaml`/`.local.php` files. Added `X-Content-Type-Options`, `X-Frame-Options`, and `Referrer-Policy` headers.
- **Authentication & Sessions**:
  - Unified password hashing: `login_verify.php` now verifies `password_hash()` and transparently upgrades legacy SHA-1 hashes on login.
  - Added `session_regenerate_id(true)` on login, `users.llogin` timestamp updates, and location validation.
  - Added `exit()` after auth redirects and enforced `setup.sessiontime` inactivity timeout in `functions/access.php`.
  - Updated `functions/signout.php` to clear session data and expire the session cookie.
  - Removed embedded third-party Razorpay script from `login.php`.
- **Endpoint Authorization & CSRF Protection**:
  - Added `functions/csrf.php` (`csrf_token()`, `csrf_field()`, `csrf_verify()`, `require_csrf()`).
  - Protected `process/admin/usr_process.php`, `process/operations/process.php`, and `process/admin/backup.php` with session, RBAC, and CSRF checks.
  - Converted destructive `GET` actions (delete user/role, toggle/delete notice) to `POST` forms with CSRF tokens.
- **SQL Injection & XSS Remediation**:
  - Refactored queries across `functions/dbfunc.php`, `process/operations/main.php`, `process/operations/scan_service.php`, `process/operations/process.php`, `process/admin/usr_process.php`, `process/operations/stats.php`, `today.php`, `register.php`, and `report.php` to use prepared statements.
  - Added `e()` HTML escaping helper in `functions/general.php` and escaped dynamic HTML/JS outputs (`json_encode()` for JS variables).
  - Allowlisted table and column identifiers in `getData()`, `getDataById()`, `getBackupData()`, and `getsl()`.
- **Externalized Credentials**:
  - Updated `functions/dbconn.php` to load environment variables or gitignored `functions/dbconn.local.php`.
  - Added `functions/dbconn.example.php` and updated `.gitignore`.
- **HMAC-Signed QR Token Support** (`api/scan.php`):
  - Added verification for `qr:<CARD>.<UNIX_EXP>.<HMAC_SHA256>` tokens using `INOUT_QR_SECRET` or `$dbConfig['qr_secret']`.

### Added
- **Documentation (`context/`)**:
  - `context/01-project-overview.md` — architecture, RBAC matrix, and request flow.
  - `context/02-database-schema.md` — full `inout` schema, drift notes, and Koha tables.
  - `context/03-functions-and-files-reference.md` — complete function & endpoint inventory.
  - `context/04-issues-and-improvements.md` — prioritized security/bug/performance audit.
  - `context/05-new-features-and-implementation-plan.md` — initial phased plan.
  - `context/06-modernization-and-scaling-plan.md` — scaling, UI/UX, architecture, and strategic roadmap.
- **Database Migrations & Mock Data**:
  - `DB/migrations/v7_upgrade.sql` — column widening, `utf8mb4` conversion, `AUTO_INCREMENT` PKs, composite indexes on `inout`, cleanup of duplicate `R01` in `Master` role, removal of `tmp3`.
  - `DB/migrations/v8_features.sql` — adds `loc.max_capacity INT NULL DEFAULT 100`.
  - `DB/mock_koha_library.sql` & `DB/mock_inout_seed.sql` — mock Koha patrons (valid, apostrophe `O'Brien`, expiring soon, restricted/debarred, expired) and sample gate entries.
- **New Pages & Admin Features**:
  - `index.php` — analytics dashboard with live KPI cards, hourly Chartist footfall chart, top categories table, currently checked-in list, Print Muster List link, and Auto-Checkout button.
  - `muster.php` — printable emergency muster list (`@media print` styled) grouped by location.
  - `audit_log.php` — latest 500 audit events + DB/Koha/PHP health cards.
  - `profile.php` — self-service password change for logged-in users.
  - `setup.php` — session timeout setting, inline per-location **Max Capacity** editor, and GD-optimized PNG banner uploader (`max 890×150`).
  - `notice.php` — `All Locations` broadcast option and delete button.
  - `today.php` — `All` / `Currently IN` / `Checked OUT` filter chips, clickable card numbers opening patron history modal, manual check-out, and **Undo** button/bar.
  - `register.php` — server-side AJAX DataTables with date range filter and streaming CSV export button.
  - `reports.php` & `report.php` — added **Category & Branch Summary**, **Peak Hours Heatmap** (weekday × hour), and **Overstay Report**.
- **New API Endpoints (`api/`)**:
  - `api/scan.php` — JSON barcode/QR check-in/check-out endpoint with live stats and Koha warnings.
  - `api/health.php` — lightweight app + Koha DB ping endpoint.
  - `api/occupancy.php` — public CORS-enabled live occupancy & capacity JSON feed.
  - `api/patron_history.php` — authenticated recent 10 visits lookup for modal display.
  - `api/register_data.php` — server-side DataTables endpoint for `register.php`.
  - `api/export_csv.php` — streaming `fputcsv()` export endpoint.
- **CLI Automation (`cli/`)**:
  - `cli/auto_checkout.php` — closes overdue `'IN'` sessions and logs results.
  - `cli/anonymize_pii.php` — clears old `email`/`mob` fields (`--days=365`, `--dry-run`).
  - `cli/daily_digest.php` — daily visit/peak-hour summary with optional `INOUT_DIGEST_WEBHOOK` POST.
- **Kiosk PWA & UX (`dash.php`, `manifest.json`, `sw.js`, `assets/css/custom.css`, `assets/js/custom.js`)**:
  - AJAX scanning without full page reload, Web Audio chimes, Koha restricted/expiring-soon warning badges.
  - Dark mode toggle persisted in `localStorage`.
  - Live DB health status dot (polls `api/health.php` every 60s).
  - Visual 10-second cooldown countdown ring.
  - Offline scan queue (`localStorage`) with automatic sync on reconnect and Service Worker registration.
  - SweetAlert2 confirmation dialogs replacing browser `confirm()` popups (preserving submit button `name`/`value`).
- **Architecture, Tests & CI**:
  - `composer.json` and `src/autoload.php` (PSR-4 loader for `InOut\` with Composer fallback).
  - `src/Koha/PatronDTO.php`, `src/Koha/PatronProviderInterface.php`, `src/Koha/MysqlPatronProvider.php` (single-`JOIN` query), and `src/Koha/RestPatronProvider.php`.
  - `tests/run_tests.php` — 10-check automated smoke test suite.
  - `.github/workflows/ci.yml` — PHP syntax lint matrix across PHP 8.1, 8.2, and 8.3.

### Changed
- **Performance**:
  - Combined 4 sequential Koha queries per scan into 1 `LEFT JOIN` query (`MysqlPatronProvider`).
  - Replaced shared `tmp1` table (`TRUNCATE` race condition) and N+1 per-day/per-location loops in `report.php` with single `GROUP BY` queries.
  - Refactored `process/operations/stats.php` and `setupStats()` to single-query aggregations.
  - Cached daily quote selection from `assets/quotes.json` in `$_SESSION`.
  - Added `?v=7.0` cache-busting query strings for `custom.css` and `custom.js` in `template/header.php`.
  - Retired `getsl()` calls on inserts in favor of `AUTO_INCREMENT` PKs.
- **UI & Navigation**:
  - Retired legacy `user.php` (now sends `302` redirect to `dash.php`).
  - Updated `template/sidebar.php` active state for `Reports` and added links to `Audit Log` and `Change Password`.
  - Re-enabled Role Edit/Delete actions in `user_mgnt.php`.

### Fixed
- Fixed `edit_role.php` referencing wrong column names (`role`/`description`/`permissions` instead of `rname`/`rdesc`/`acc_code`) and strict `$msg === 1` comparison.
- Fixed `edit_user.php` page title (`"Edit Role"` → `"Edit User"`).
- Fixed `reports.php` empty `$acc_code` and Master location switcher updating `$_SESSION['lib']` instead of `$_SESSION['loc']` after HTML output.
- Fixed `process/admin/backup.php` unreachable `logthis()` after `exit` and eliminated temporary SQL file writes in the webroot.
- Fixed all 0-argument `mysqli_error()` calls that throw `ArgumentCountError` on PHP 8+.
- Fixed `dash.php` duplicate `<body>`, invalid base64 MIME type, and hardcoded `/inout/dash.php` redirect.
- Fixed `assets/js/analogclock.js` crash when clock is inactive and September zero-padding bug (`month < 9` → `month < 10`).
- Fixed `assets/js/clock.js` crash when `#canvas` is absent.
- Fixed `functions/dbfunc.php` `getBackupData()` filtering in PHP after `LIMIT 10`.

### Removed
- Removed unused JS plugins from `template/footer.php` (`fullcalendar`, `jquery-jvectormap`, `nouislider`, `jquery.bootstrap-wizard`, `jasny-bootstrap`, `bootstrap-tagsinput`, `arrive.min.js`).
- Removed duplicate `assets/fonts/` directory and unused `assets/js/jquery-1.10.2.js`.
- Removed dead functions `getQueue()`, `getTablet()`, and `getDataBySpesificId()` from `functions/dbfunc.php`.

---

## Verification Summary
- **PHP 8.1.13 `php -l`**: 0 syntax errors across all 51 custom PHP files.
- **Automated Tests** (`php tests/run_tests.php`): **10 passed, 0 failed**.
- **Live Apache & MySQL Checks** (`http://localhost/inout/`):
  - `login.php` → `200`, `api/health.php` → `200` (`app: true, koha: true`), `api/occupancy.php` → `200`.
  - Protected paths (`DB/inout.sql`, `functions/dbconn.local.php`, `context/`, `cli/`) → `403`.
  - Unauthenticated APIs (`register_data.php`, `export_csv.php`) → `401`.
  - `user.php` → `302` to `dash.php`.
- **CLI Tools**: `cli/anonymize_pii.php --days=365 --dry-run` and `cli/daily_digest.php` verified cleanly.

## Upgrade Notes
1. Back up your existing `inout` database.
2. Apply `DB/migrations/v7_upgrade.sql`, then `DB/migrations/v8_features.sql`.
3. Copy `functions/dbconn.example.php` to `functions/dbconn.local.php` and configure database credentials (and optional `qr_secret`).
4. Optional cron jobs:
   - `0 21 * * * /usr/bin/php /path/to/inout/cli/auto_checkout.php`
   - `5 21 * * * /usr/bin/php /path/to/inout/cli/daily_digest.php`
   - `0 2 1 * * /usr/bin/php /path/to/inout/cli/anonymize_pii.php --days=365`
