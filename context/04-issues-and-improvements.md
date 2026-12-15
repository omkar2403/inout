# Issues & Improvements Audit

Findings are grouped by severity and category based on a full line-by-line review of all custom source files and SQL schemas.

---

## 1. Critical Security Vulnerabilities

### S1. Unauthenticated Process Endpoints (Privilege Escalation & Data Exfiltration)
The following backend action files do **not** call `session_start()` or include `functions/access.php`:
- `process/admin/usr_process.php` — Anyone on the network can **create/edit/delete users and roles**, including granting `Master` access (`S01;A02;R01;N01;`).
- `process/operations/process.php` — Anyone can modify global `setup`, add locations, and create/toggle notices.
- `process/admin/backup.php` — Anyone can **download the full SQL dump** of the database (including patron emails, mobile numbers, and user password hashes).

### S2. Missing `exit()` After Redirect in `functions/access.php`
In [access.php](file:///Users/mac-mini-01/Projects/inout/functions/access.php#L9-L11):
```php
if(!in_array($acc_code, $user_access)){
    header('location:index.php');
}
```
Without `exit();`, PHP continues executing the rest of the protected page and leaks its HTML/data in the HTTP response body to unauthorized users.

### S3. Widespread SQL Injection (SQLi)
Only `login_verify.php` uses a prepared statement. Almost every other query interpolates `$_GET`, `$_POST`, `$_SESSION`, or Koha strings directly into SQL:
- `process/operations/main.php` (lines 14, 18, 22, 26, 30, 34, 38, 42, 45, 52, 55, 57, 65, 77, 89, 96) — `$usn` from `$_GET['id']` directly in both `$koha` and `$conn` queries! Also patron names/emails containing `'` (e.g., `O'Brien`) break inserts.
- `process/admin/usr_process.php` (all `INSERT`/`UPDATE`/`DELETE` queries using `$_POST` / `$_GET`)
- `process/operations/process.php` (`$activedash`, `$libtime`, `$noname`, `$nhead`, `$nbody`, `$nfoot`, `$id`, `$status`, `$loc`)
- `report.php` (`$usn`, `$fdate`, `$tdate`, `$ftime`, `$ttime`, `$slib`)
- `today.php`, `register.php` (`$slib`)
- `functions/dbfunc.php` (`getspecificrole`, `getspecificuser`, `getData`, `getDataById`, `getDataBySpesificId`, `checknews`, `getBackupData`, `logthis`)

### S4. Cross-Site Scripting (XSS)
Unescaped database and request output rendered directly into HTML or inline `<script>` tags:
- `dash.php` (`$_SESSION['lib']`, `$_SESSION['locname']`, `$data['nhead']`, `$data['nbody']`, `$data['nfoot']`, `$e_name`, `$usn`, `$onequote['content']`, `$_SERVER['PHP_SELF']`)
- `notice.php` (`$row['nhead']`, `$row['nbody']`, `$row['nfoot']`, `$row['loc']`)
- `today.php`, `register.php`, `report.php` (all table cells + inline `var printMsg = '...'` JS strings)
- `setup.php`, `reports.php`, `user_mgnt.php`, `index.php` (`$_SESSION['user_name']`)

### S5. No CSRF Protection & Destructive GET Endpoints
- State-changing actions run via `GET` links (`?deluser=`, `?delrole=`, `?nid=&status=&loc=`), making them trivial to trigger via CSRF or browser prefetch.
- No CSRF tokens on any form.

### S6. Hardcoded Credentials & Insecure Session Handling
- `functions/dbconn.php` commits hardcoded `root`/`root` DB credentials directly to source control.
- `install.md` documents weak default credentials (`master`/`superuser`, `admin`/`library`, `user`/`123456`).
- `login_verify.php` does not call `session_regenerate_id(true)` after successful authentication (session fixation risk).
- `functions/signout.php` does not clear the session cookie.
- `process/admin/backup.php` temporarily writes the SQL dump directly inside the web-accessible `process/admin/` directory before streaming it.
- `login.php` line 101 embeds an external third-party payment script (`checkout.razorpay.com`) on the login page.

---

## 2. Critical & High Functional Bugs

### B1. Broken Authentication for Newly Created / Edited Users (`sha1` vs `password_hash`)
- `login_verify.php` line 33 hashes passwords with `sha1($pass)`.
- `process/admin/usr_process.php` lines 68 & 92 hash passwords with `password_hash(..., PASSWORD_DEFAULT)`.
- **Impact**: Every new user added or password changed in User Management is **permanently unable to log in**.

### B2. `reports.php` Access Control Is Broken (`$acc_code = ""`)
- `reports.php` line 4 sets `$acc_code = "";`.
- No role has `""` in `acc_code` (except if an `acc_code` ends with `;`, `explode(';', 'INDEX;R01;')` produces a trailing `""` element!).
- Combined with the missing `exit()` in `access.php`, authorization on `reports.php` works purely by accident.

### B3. Master Location Switcher in `reports.php` Updates the Wrong Session Key
- `reports.php` line 12 sets `$_SESSION["lib"] = $_POST['slib'];` (which holds the college name!).
- Line 15 reads `$slib = $_SESSION['loc'];`, so selecting a location in the dropdown **never changes** the location filter in reports.

### B4. `edit_role.php` Uses Wrong Database Column Names & Type Comparison Bug
- Lines 30, 43, 47 read `$row['permissions']`, `$row['role']`, `$row['description']`.
- The `roles` table actually has columns `acc_code`, `rname`, `rdesc`.
- Line 94 checks `if ($msg === 1)` against `filter_input(..., FILTER_SANITIZE_NUMBER_INT)` which returns string `'1'`, so the notification never displays.
- Edit/delete role action buttons in `user_mgnt.php` are commented out.

### B5. Backup Logging Is Dead Code (`exit` Before `logthis`)
- In `process/admin/backup.php`, line 76 executes `exit;` before lines 80–81 (`logthis(...)`).
- Consequently, `backup.php`'s **Backup History** table never records new backups.

### B6. PHP 8 Fatal Errors (`mysqli_error()` Called Without `$conn`)
- `functions/dbfunc.php` lines 89, 92, 95, 98, 101
- `process/operations/main.php` lines 7, 15, 31, 35, 39, 43, 46, 53, 56, 58, 66, 78
- `process/operations/process.php` lines 9, 18, 28, 32, 36, 48
- `today.php` line 47, `setup.php` line 209
- On PHP 8+, calling `mysqli_error()` with 0 arguments throws `ArgumentCountError`.

### B7. `process/operations/main.php` Logic & Runtime Bugs
- Line 18 queries `patronimage` using `$data1[1]` even when `$data1` is `null` (invalid cardnumber) → PHP 8 warnings/errors before the `if ($data1)` check on line 29.
- Line 41 compares `$chk4['loc'] != $_SESSION['locname']`, but `$loc` inserted into `inout` is `$_SESSION['loc']` (works only if both match).
- Line 106 sets `$msg = "3"` without defining `$time`, `$otime`, `$usn` safely in some branches.
- `dash.php` line 158 uses invalid MIME type `data:image/jpg/png/jpeg;base64,...` instead of `image/jpeg` (or detected MIME).

### B8. Hardcoded Redirect Path in `dash.php`
- Line 283: `window.location.replace("/inout/dash.php");` breaks if the app is deployed under any path other than `/inout/`.

### B9. Uncalled `ob_start()` & Uninitialized Session Bugs
- `index.php` and `user_mgnt.php` call `ob_end_flush()` without `ob_start()`.
- `edit_user.php` line 8 sets `$title = "Edit Role"` instead of `"Edit User"`.
- `dash.php` calls `process/operations/main.php` (which calls `session_start()`), then includes `template/header.php` before `require "functions/dbfunc.php"`, and outputs `<body>` twice (once in `dash.php` line 61).
- `report.php` outputs `header("location:...")` nowhere, but `reports.php` line 13 calls `header("location:reports.php")` *after* `template/header.php` and `template/sidebar.php` have already sent HTML output!

### B10. Broken JavaScript Clocks
- `assets/js/analogclock.js`:
  - Runs unconditionally on `dash.php` even when `activedash !== 'clock'`, causing `TypeError: Cannot read properties of undefined (reading 'innerHTML')`.
  - Uses `if (month < 9)` instead of `if (month < 10)`, so September displays as `9` instead of `09`.
  - Uses string-based `setInterval("clock()", 100)`.
- `assets/js/clock.js`:
  - Top-level `document.getElementById("canvas").getContext("2d")` crashes on `user.php` (no `#canvas` element), preventing `startTime()` digital clock from ever running.

---

## 3. Performance, Concurrency & Data Integrity Issues

| Issue | Location | Impact |
|---|---|---|
| **Manual PK generation (`getsl()`)** | `functions/general.php` | Race conditions under concurrent scans or admin writes → duplicate primary key errors. |
| **Shared `tmp1` table with `TRUNCATE`** | `report.php` lines 88–92, 226 | Concurrent Student Short Reports overwrite/wipe each other's data. Can be replaced with a single `GROUP BY date` SQL query (`SUM(TIME_TO_SEC(SUBTIME(exit, entry)))`). |
| **N+1 query storm in Statistical Report** | `report.php` lines 324–365 | Executes 3 SQL queries **per day per location**. A 1-year report across 5 locations runs **5,475 queries** instead of 1 `GROUP BY date, loc, gender` query! |
| **Missing DB indexes on `inout`** | `DB/inout.sql` | Full table scans on every kiosk scan and every report. |
| **Schema drift** | `DB/inout.sql` vs `updatedb.txt` | Fresh installs get narrower `cardnumber varchar(15)` and `loc varchar(30)` than migrated v5 installs (`30` / `100`). |
| **Charset mismatch** | `DB/inout.sql` vs `dbconn.php` | Tables use `latin1`/`utf8` while connection uses `utf8mb4`. |
| **Backup history filter bug** | `functions/dbfunc.php` `getBackupData()` | Queries `LIMIT 10` across *all* log rows, then filters in PHP. Also `backup.php` logs time as `His` (`143025`) without colons. |
| **Unused/dead code** | `dbfunc.php` (`getQueue`, `getTablet`), `DB` (`tmp3`), `setup` (`sessiontime`), `blank.php`, `stats.php` (`$extraCount`) | Clutters maintenance and confuses contributors. |
| **Last login never updated** | `users.llogin` | Column exists and is seeded, never updated on login in `login_verify.php`. |
| **Stale sidebar active state** | `template/sidebar.php` line 44 | Checks `$title === 'Report'`, while `reports.php` sets `$title = 'Reports'` (never highlights!). |
| **Notice limit & XSS/GET toggle** | `dbfunc.php` `getNews()` | Only displays latest 5 notices; no delete/edit capability; cannot show global notices for all locations. |
| **Hardcoded `date("20y-m-d")`** | `process/operations/process.php` line 4 | Should be `date("Y-m-d")`. |
