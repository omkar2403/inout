# Modernization & Scaling Implementation Plan

This roadmap covers all **performance, UI/UX, architecture, and strategic feature** improvements beyond the v7 security/stability baseline already implemented.

---

## Roadmap Overview

```mermaid
flowchart LR
    M1["Phase 1: Quick Wins\n(Security, Speed, Cleanup)"] --> M2["Phase 2: UI & Kiosk UX\n(Polish, SweetAlert2, Dark Mode)"]
    M2 --> M3["Phase 3: Server-Side Data\n& Public Occupancy API"]
    M3 --> M4["Phase 4: Architecture\n(Front Controller, Koha API, Tests)"]
    M4 --> M5["Phase 5: Strategic Features\n(PWA Offline, Retention, Alerts)"]
```

| Phase | Focus | Estimated Effort | Priority |
|---|---|---|---|
| **Phase 1** | Quick Wins: `.htaccess`, single-`JOIN` Koha query, asset cleanup, retire `getsl()` | 0.5–1 day | High |
| **Phase 2** | UI & Kiosk UX: Unified dark-mode kiosk, countdown ring, SweetAlert2, muster list, mobile filters | 1–2 days | High |
| **Phase 3** | Data Scalability & Public API: Server-side DataTables, streaming CSV, daily quote cache, occupancy widget | 1–2 days | Medium–High |
| **Phase 4** | Architecture Modernization: `public/` webroot, Composer/PSR-4, Repositories, Koha REST adapter, PHPUnit | 3–5 days | Medium |
| **Phase 5** | Strategic Differentiators: Offline PWA queue, PII retention, QR/mobile ID, heatmap & evening digest | 3–5 days | Optional / Roadmap |

---

## Phase 1: High-ROI Quick Wins (Speed, Cleanup & Webroot Hardening)

### 1.1 Protect Internal Directories Immediately (`.htaccess`)
- **Action**: Add root `.htaccess` (and directory-level `.htaccess` where needed) blocking direct HTTP access to `DB/`, `cli/`, `context/`, `functions/`, `*.sql`, `*.md`, `*.txt`, and `.git/`.
- **Files**: `.htaccess` (new).
- **Done when**: `curl -I http://localhost/inout/DB/inout.sql` and `http://localhost/inout/functions/dbconn.local.php` return `403 Forbidden`.

### 1.2 Single-`JOIN` Koha Lookup in `scan_service.php`
- **Action**: Replace the 4 sequential queries (`borrowers`, `patronimage`, `categories`, `branches`) with a single `LEFT JOIN` query.
- **Files**: `process/operations/scan_service.php`.
- **Done when**: Each barcode scan runs **1** query on `koha_library` instead of 4.

### 1.3 Retire `getsl()` in Favor of `AUTO_INCREMENT`
- **Action**: Remove `getsl()` calls across `scan_service.php`, `process/operations/process.php`, `process/admin/usr_process.php`, and `functions/dbfunc.php` (`logEvent()`), letting MySQL assign PKs via `AUTO_INCREMENT` and reading `$conn->insert_id`.
- **Prerequisite**: `DB/migrations/v7_upgrade.sql` must be applied first (already done on local DB).
- **Done when**: Zero `SELECT MAX(...)` PK generators remain; concurrent inserts cannot collide.

### 1.4 Remove Unused JS/CSS & Deduplicate Assets
- **Action**:
  - Trim unused plugins from `template/footer.php`: `fullcalendar`, `jquery-jvectormap`, `nouislider`, `jquery.bootstrap-wizard`, `jasny-bootstrap`, `bootstrap-tagsinput`, `arrive.min.js`.
  - Remove duplicate `assets/fonts/` (keep `assets/css/fonts/`), remove unused `assets/js/jquery-1.10.2.js` once `user.php` is retired or updated.
  - Add cache-busting `?v=` query parameter on `custom.css` / `custom.js`.
- **Done when**: Admin & kiosk pages load noticeably smaller payloads with zero 404 or console errors.

### 1.5 Cache `quotes.json` & Banner/Book Uploads
- **Action**:
  - Cache daily quote selection in session or APCu instead of decoding the 4,502-line `assets/quotes.json` on every load.
  - Add GD image resize + optimization when uploading `banner.png` in `process/operations/process.php`.
- **Done when**: `dash.php` does not re-parse `quotes.json` on every refresh.

---

## Phase 2: UI Polish & Kiosk UX Upgrades

### 2.1 Unify Kiosk (`dash.php`) & Retire Legacy `user.php`
- **Action**:
  - Remove or redirect `user.php` → `dash.php`.
  - Add a **Dark Mode / High-Contrast Kiosk Toggle** (persisted in `localStorage` + CSS variables in `assets/css/custom.css`).
  - Add a subtle **online/DB health status dot** in the top corner (pings lightweight `api/health.php` every 60s).
  - Add a **visual 10-second cooldown countdown ring** around the warning message.
- **Files**: `dash.php`, `user.php`, `api/health.php` (new), `assets/css/custom.css`.

### 2.2 Replace Browser `confirm()` With SweetAlert2 & Add Undo Toast
- **Action**: Replace inline `onsubmit="return confirm(...)"` calls in `index.php`, `notice.php`, and `user_mgnt.php` with `swal()` confirmation dialogs (already vendored in `assets/js/plugins/sweetalert2.js`).
- **Action**: Add a 5-second **Undo Check-Out** action for manual check-outs in `today.php` / `index.php`.
- **Files**: `assets/js/custom.js`, `index.php`, `today.php`, `notice.php`, `user_mgnt.php`.

### 2.3 Quick Filter Chips, Patron Modal & Empty States
- **Action**:
  - Add quick filter chips (`Currently IN`, `Students`, `Faculty`) above the table in `today.php` and `register.php`.
  - Clicking a card number opens a modal displaying that patron's recent 10 visits (`api/patron_history.php`).
  - Add clean Material-icon empty states across `index.php`, `today.php`, `backup.php`, and `audit_log.php`.
  - Add loading spinner / button disable on submit for `backup.php` and `reports.php`.

### 2.4 Printable Emergency Muster List
- **Action**: Add a **Print Muster List** button on `index.php` linking to `muster.php` — a clean `@media print`-styled page listing all currently checked-in patrons grouped by location with entry time and total count.
- **Files**: `muster.php` (new), `index.php`, `template/sidebar.php`.

---

## Phase 3: Scalability, Server-Side Data & Public API

### 3.1 Server-Side DataTables & Streaming CSV Export
- **Action**:
  - Create `api/register_data.php` implementing DataTables server-side protocol (`draw`, `start`, `length`, `search`, `order`) with `fdate`/`tdate`/`loc` filters.
  - Update `register.php` to fetch pages via AJAX instead of rendering thousands of `<tr>` rows in PHP.
  - Add `api/export_csv.php` that streams large date-range exports directly to `php://output` using `fputcsv()` (constant memory usage).
- **Files**: `api/register_data.php` (new), `api/export_csv.php` (new), `register.php`, `reports.php`.

### 3.2 Live Public Occupancy API & Embeddable Widget
- **Action**: Create read-only `api/occupancy.php` returning per-location current occupancy, optional `max_capacity`, and status (`Open`/`Busy`/`Full`) with CORS headers enabled.
- **Action**: Add `loc.max_capacity` column in a follow-up migration and editable field in `setup.php`.
- **Files**: `api/occupancy.php` (new), `setup.php`, `DB/migrations/v8_features.sql` (new).

### 3.3 New Analytical Reports
- **Action**: Add to `reports.php` / `report.php`:
  - **Peak Hours Heatmap** (weekday × hour matrix)
  - **Category & Branch Summary** (visits, unique visitors, avg duration)
  - **Overstay Report** (patrons checked in longer than configurable threshold, e.g. 6 hours)
  - **Unique Visitors vs Total Visits**

---

## Phase 4: Architecture Modernization & Maintainability

### 4.1 Composer, PSR-4 Autoloading & Strict Types
- **Action**: Add `composer.json` with PSR-4 namespace `InOut\\` mapped to `src/`. Add `declare(strict_types=1);` to all new/refactored classes.
- **Proposed directory layout**:
  ```text
  inout/
  ├── public/            # Apache DocumentRoot (index.php, assets/)
  ├── src/
  │   ├── Config/        # Env & DB bootstrap
  │   ├── Controllers/   # Auth, Kiosk, Admin, Reports, Api
  │   ├── Repositories/  # EntryRepository, UserRepository, SetupRepository
  │   ├── Koha/          # PatronProviderInterface, MysqlPatronProvider, RestPatronProvider
  │   └── Support/       # Csrf, Auth, AuditLogger, Validator
  ├── views/             # Clean PHP templates
  ├── cli/               # auto_checkout.php, digest.php
  ├── DB/                # Base schema + versioned migrations
  └── tests/             # PHPUnit test suite
  ```

### 4.2 Decouple Koha Behind `PatronProviderInterface`
- **Action**:
  - Extract Koha lookup logic into `PatronProviderInterface::findActiveByCard(string $cardNumber): ?PatronDTO`.
  - Provide `MysqlPatronProvider` (current direct DB integration) and `RestPatronProvider` (Koha REST API `/api/v1/patrons` with OAuth2/Basic Auth) selectable via config.
- **Benefit**: Survives Koha schema upgrades and enables remote/cloud kiosks without exposing MySQL port 3306.

### 4.3 Automated Tests & CI
- **Action**: Add PHPUnit tests covering:
  - Check-in, 10s cooldown, check-out, duration calculation
  - Cross-location auto-transfer
  - Expired card, restricted/debarred warning, expiring-soon warning
  - Apostrophe/Unicode names (`O'Brien`, non-ASCII)
  - Auth & RBAC redirects + CSRF verification
- **Action**: Add a GitHub Actions workflow running `php -l` and `phpunit` on PHP 8.1, 8.2, and 8.3.

---

## Phase 5: Strategic Differentiators (Future Roadmap)

### 5.1 Offline-First Kiosk PWA Queue
- Add `manifest.json` + Service Worker + IndexedDB scan queue in `dash.php`.
- When `fetch('api/scan.php')` fails due to transient Wi-Fi loss, store `{card, timestamp, loc}` locally, display `"Queued (Offline)"`, and auto-sync when online.

### 5.2 Privacy & Data Retention Policy
- Add configurable `retention_days` setting in `setup.php` (e.g., 365 days).
- Add CLI command `cli/anonymize_pii.php` to null out `email` and `mob` on rows older than `retention_days` while preserving anonymized aggregate counts for historical reporting.

### 5.3 QR / Mobile ID Support
- Extend `api/scan.php` to accept signed/short-lived QR tokens (`qr:<payload>.<sig>`) alongside standard barcode card numbers, verified with HMAC secret in `dbconn.local.php`.

### 5.4 Evening Summary Digest & Alerts
- Add `cli/daily_digest.php` cron script that compiles total visits, unique visitors, peak hour, and auto-closed session count and dispatches via SMTP / Slack webhook / Telegram bot.

---

## Suggested Execution Order & Verification Checklist

1. Start with **Phase 1** immediately (low risk, biggest immediate gain in security and speed).
2. Roll out **Phase 2** directly on top of the existing `dash.php` and `index.php` templates.
3. Implement **Phase 3** once database volume warrants server-side DataTables and public occupancy embedding.
4. Execute **Phase 4** incrementally (introduce `PatronProviderInterface` and `tests/` first before moving files into `public/` and `src/`).
5. Pick **Phase 5** items selectively based on institutional needs (offline reliability vs privacy vs mobile QR).
