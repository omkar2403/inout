# New Features & Phased Implementation Plan

Based on the project's purpose—a **Koha-integrated library gate register & analytics system**—below are high-value new features and a structured implementation plan that fixes critical security/stability flaws first before adding capabilities.

---

## Proposed New Features

### 1. Rich Admin Analytics Dashboard (`index.php`)
Replace the bare `"Welcome <name>.."` landing page with a real-time dashboard powered by the already-vendored `chartist.min.js`:
- **Live Occupancy Cards**: Currently inside, today's total visits, average visit duration, gender breakdown, and active gates count.
- **Hourly Peak Footfall Chart**: Entry/exit counts by hour for today (and 7-day rolling trend).
- **Top Categories & Branches**: Breakdown from `inout.cc` and `inout.branch`.
- **Currently Checked-In List**: Quick view of who is inside right now with elapsed time and a one-click manual checkout button.

### 2. Auto-Checkout & Unclosed Session Manager
Currently, patrons who forget to scan out stay `'IN'` with `exit = libtime` forever, and `today.php`/reports treat them inconsistently.
- Add a **scheduled/manual Auto-Checkout action** (CLI script + admin button) that closes stale `'IN'` sessions past `libtime` or midnight and marks a `checkout_type` (`AUTO` vs `SCAN` vs `MANUAL`).
- Allow admins to **manually check out** or **correct** an entry/exit timestamp from `today.php` / `register.php` with audit logging in `log`.

### 3. Kiosk UX Enhancements (`dash.php`)
- **AJAX Barcode Scanning (No Full Page Reload)**: Submit barcode scans via `fetch()` to a JSON endpoint, eliminating flicker, preserving clock/quote/banner state, and keeping the barcode input permanently focused.
- **Audio Feedback (Web Audio API / Chimes)**: Distinct tones for Check-In (success chime), Check-Out (neutral chime), Cooldown warning, and Invalid/Expired card (error buzz) so staff don't need to watch the screen.
- **Live Occupancy Counter & Capacity Alert**: Configure `max_capacity` per location; display live occupancy % and warn when near/at capacity.
- **Patron Status Warnings from Koha**: Optionally show alert badges on scan if a patron is `debarred` (restricted), has overdue books (`issues` due before today), or has approaching `dateexpiry` (e.g., within 7 days).
- **Configurable Cooldown**: Move hardcoded 10-second `tmp2` cooldown into `setup` table.

### 4. Notice & Digital Signage Manager (`notice.php` & `setup.php`)
- Full CRUD (Add, Edit, Delete, Schedule start/end date, Pin priority, `"All Locations"` broadcast option).
- Upload **Banner image** and **New Arrivals book covers** directly from `setup.php` with validation (size/MIME/extension) instead of manual FTP/SSH file replacement.
- Support auto-rotating carousel of multiple active notices or switching between Quote / Clock / New Arrivals on a timer.

### 5. Enhanced Reporting & Export
- **Consolidated SQL Reports** (zero `tmp1` table, single-query aggregations).
- **New Report Types**:
  - *Peak Hours / Heatmap Report* (day-of-week × hour matrix for staffing decisions).
  - *Category & Branch Summary* (grouped counts & average duration by `cc` / `branch`).
  - *Unique Visitors vs Total Visits* (distinct `cardnumber` count).
  - *Currently Inside Report* (printable emergency muster list!).
  - *Long-Stay / Overstay Report* (patrons staying longer than configurable hours).
- **Server-Side Pagination & Date-Range Filtering** on `register.php` (remove hardcoded `LIMIT 500`).
- **Direct CSV/Excel Download** for large date ranges without crashing browser DataTables memory.

### 6. Audit Log Viewer & Health Diagnostics
- Promote `log` table to a proper **Audit Log** tracking logins, failed logins, user/role edits, manual checkouts, setup changes, and backups.
- Add a **System Status** card checking DB connectivity (`inout` and `koha_library`), table sizes, Koha sync reachability, PHP version, and disk space.

### 7. Multi-Location & Security Modernization
- **Environment Config (`.env` / `config.php` outside VCS)** with `.env.example` / `dbconn.example.php`.
- **Role-Based Location Scoping**: Assign Admins/Operators to specific location(s) in DB so they cannot pick arbitrary locations at login.
- **Session Timeout Enforcement**: Actually enforce the existing unused `setup.sessiontime` setting (`7200` seconds).
- **Password Change Self-Service**: Allow logged-in users to change their own password (requires current password).
- **First-Run / Setup Wizard or CLI Migration Script**: Eliminate manual `updatedb.txt` steps with versioned SQL migrations.

---

## Phased Implementation Plan

```mermaid
flowchart TD
    P1["Phase 1: Critical Security & Auth Fixes"] --> P2["Phase 2: DB Schema & Query Optimization"]
    P2 --> P3["Phase 3: Core Feature Upgrades"]
    P3 --> P4["Phase 4: Verification & Deployment Hardening"]
```

### Phase 1: Critical Security & Functional Fixes (Immediate Priority)
1. **Unify Password Hashing**
   - Update `login_verify.php` to use `password_verify()`.
   - Add seamless legacy SHA-1 upgrade on login (`hash_equals(sha1($pass), $user['pass'])` → re-hash with `password_hash()` and save).
   - Call `session_regenerate_id(true)` on login; update `users.llogin`.
   - Enforce `setup.sessiontime` inactivity timeout in `functions/access.php`.
2. **Lock Down All Endpoints & Fix RBAC**
   - Add `exit();` after `header('location:index.php')` in `functions/access.php`.
   - Add `session_start()` + `access.php` role checks to `process/admin/usr_process.php`, `process/operations/process.php`, and `process/admin/backup.php`.
   - Fix `$acc_code = "R01"` in `reports.php`, remove duplicate `R01` in `roles`, and fix `reports.php` Master location switcher (`$_SESSION['loc']` before HTML output).
   - Convert destructive GET actions (`deluser`, `delrole`, notice toggle) to `POST` with CSRF tokens.
3. **Eliminate SQLi, XSS, and PHP 8 Fatal Errors**
   - Refactor all queries in `functions/dbfunc.php`, `process/operations/main.php`, `process/operations/process.php`, `process/admin/usr_process.php`, `today.php`, `register.php`, and `report.php` to **prepared statements**.
   - Replace every 0-arg `mysqli_error()` with `mysqli_error($conn)` (or exception-safe error handling).
   - Escape all dynamic HTML/JS output with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` and `json_encode()` for JS variables (`printMsg`).
4. **Fix Broken Pages & JS Errors**
   - Fix `edit_role.php` column names (`rname`, `rdesc`, `acc_code`) and `$msg == 1` comparison; re-enable role edit/delete links in `user_mgnt.php`.
   - Fix `edit_user.php` page title (`"Edit User"`).
   - Move `logthis()` **before** `exit;` in `process/admin/backup.php` and stream SQL output directly via `php://output` (never write dump to webroot).
   - Fix `dash.php` duplicate `<body>`, invalid base64 MIME, hardcoded `/inout/dash.php` redirect (use relative `dash.php`), and guard `analogclock.js` when `.analogclock` is absent (plus `month < 10`).
   - Guard `clock.js` `#canvas` access so `user.php` digital clock works.
   - Remove third-party Razorpay script from `login.php`.
   - Move DB credentials out of tracked code into `functions/dbconn.local.php` (gitignored) + `dbconn.example.php`.

### Phase 2: Database Schema & Query Optimization
1. **Create Consolidated Migration (`DB/migrations/v7_upgrade.sql`) & Update `DB/inout.sql`**
   - Widen `inout.cardnumber` → `varchar(30)`, `inout.loc` & `loc.loc` → `varchar(100)`.
   - Convert PKs (`inout.sl`, `log.id`, `news.id`, `roles.id`, `users.id`) to `AUTO_INCREMENT`; retire `getsl()`.
   - Add `PRIMARY KEY` on `setup.var`, `UNIQUE` on `loc.loc`.
   - Convert tables to `utf8mb4` / `utf8mb4_unicode_ci`.
   - Add composite indexes on `inout`: `(date, loc, status)`, `(cardnumber, date, status)`, `(date, gender, loc)`, `(loc, sl)`.
   - Add columns: `inout.checkout_type ENUM('SCAN','AUTO','MANUAL') DEFAULT 'SCAN'`, `loc.max_capacity INT NULL`, `news.start_date`, `news.end_date`, `news.is_global TINYINT(1) DEFAULT 0`.
   - Drop dead `tmp3` table (and remove unused `getQueue`/`getTablet` functions and `blank.php`).
2. **Eliminate `tmp1` & N+1 Report Queries**
   - Rewrite Student Short Report in `report.php` as a single `SELECT date, DAYNAME(date), SUM(TIME_TO_SEC(SUBTIME(exit, entry))) ... GROUP BY date`.
   - Rewrite Statistical Report in `report.php` as a single `GROUP BY date, loc, gender` query.
   - Update `getBackupData()` to filter `WHERE action = ?` in SQL before `LIMIT 10`.
   - Refactor `setupStats()` to fetch all settings in a single `SELECT var, value FROM setup`.

### Phase 3: New Features Rollout
1. **JSON Kiosk API (`api/scan.php`) + Live AJAX `dash.php`**: No-reload scanning, audio chimes, live occupancy & capacity bar, configurable cooldown, Koha overdue/debarred/expiry alerts.
2. **Admin Analytics Dashboard (`index.php`)**: KPI cards, Chartist hourly/weekly footfall charts, category/branch breakdown, currently-inside quick table.
3. **Auto-Checkout & Manual Checkout**: `cli/auto_checkout.php` cron script + admin trigger + manual checkout button with audit logging.
4. **Full Notice & Asset Management**: Edit/delete/schedule/global notices; validated banner & New Arrivals uploader in `setup.php`.
5. **New Reports & Audit Log Page**: Peak Hours, Category/Branch summary, Unique Visitors, Currently Inside muster list, Overstay report, Server-side paginated `register.php`, and `audit_log.php`.
6. **Self-Service Password Change & Location Scoping**: `profile.php` + user-location assignment table.

### Phase 4: Verification & Deployment Hardening
1. Verify PHP 8.x syntax across all PHP files (`php -l`).
2. Test auth matrix (`Master`, `Admin`, `User`, unauthenticated) across all pages and process endpoints.
3. Test kiosk edge cases: valid scan in, 10s cooldown, scan out, cross-location auto-transfer, expired/invalid card, apostrophe in patron name (`O'Brien`), missing photo.
4. Test concurrent report generation (two simultaneous Short Student Reports) and backup download + history logging.
5. Update `install.md` and `README.md` with new env config, migration, and cron setup instructions.
