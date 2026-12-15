# Functions & Files Reference

This document catalogs **every custom function** and **every PHP/JS/CSS source file** in the repository.

---

## 1. Custom PHP Functions

### `functions/dbconn.php`
| Function | Signature | Behavior | Issues |
|---|---|---|---|
| `sanitize` | `sanitize(mysqli $conn, string\|null $str): string` | Returns `$conn->real_escape_string($str)` if non-null, else `''`. | Escaping is not a substitute for prepared statements; used inconsistently. |

**Global state initialized**:
- `$servername = "localhost"`, `$username = "root"`, `$password = "root"`, `$db = "inout"`, `$koha_db = "koha_library"`
- `mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT)`
- `date_default_timezone_set("Asia/Kolkata")`
- `$conn` (`mysqli`), `$koha` (`mysqli`) with `utf8mb4` charset

---

### `functions/dbfunc.php` (12 functions)
| Function | Signature | Query / Behavior | Callers | Issues |
|---|---|---|---|---|
| `getroles` | `getroles($conn)` | `SELECT * FROM roles` → returns `mysqli_result` | None (unused) | Calls `exit` on error |
| `getspecificrole` | `getspecificrole($conn, $id)` | `SELECT * FROM roles where id=$id` → returns `mysqli_result` | None (unused) | **SQLi** (`$id` unparameterized) |
| `getusers` | `getusers($conn)` | `SELECT * FROM users` → returns `mysqli_result` | None (unused) | — |
| `getspecificuser` | `getspecificuser($conn, $id)` | `SELECT * FROM users where id=$id` → returns `mysqli_result` | None (unused) | **SQLi** (`$id` unparameterized) |
| `getData` | `getData($conn, $table)` | `SELECT * FROM $table` → returns `mysqli_result` | `notice.php`, `user_mgnt.php`, `edit_user.php` | Unvalidated table identifier |
| `getDataById` | `getDataById($conn, $table, $id)` | `SELECT * FROM $table where id=$id` → returns `mysqli_result` | `login_verify.php`, `user_mgnt.php`, `edit_user.php`, `edit_role.php` | **SQLi** (`$id`, `$table` unparameterized) |
| `getQueue` | `getQueue($conn)` | `SELECT count(_id) FROM reg WHERE status='queue' AND session='{$_SESSION['t']}'` | None (**dead code**) | Leftover from another project (`reg` table does not exist) |
| `getTablet` | `getTablet($conn)` | `SELECT tabletname FROM tablet ORDER BY tabletname` | None (**dead code**) | Leftover from another project (`tablet` table does not exist) |
| `getDataBySpesificId` | `getDataBySpesificId($conn, $table, $var, $var2)` | `SELECT * FROM $table where $var = $var2` | None (unused) | Typo (`Spesific`), **SQLi** |
| `setupStats` | `setupStats($conn)` | Runs **5 separate SELECTs** on `setup` (`cname`, `libtime`, `noname`, `banner`, `activedash`) → returns indexed array `[$cc, $libtime, $noname, $banner, $activedash]` | `setup.php` | PHP 8 `ArgumentCountError`: calls `mysqli_error()` with 0 args! N+1 style queries |
| `getNews` | `getNews($conn)` | `SELECT * FROM news ORDER BY id DESC LIMIT 5` → returns `mysqli_result` | `notice.php` | Hardcoded limit of 5 (older notices unreachable in UI) |
| `checknews` | `checknews($conn, $loc)` | `SELECT * From news WHERE loc = '$loc' AND status = 'Yes' ORDER BY id DESC` → returns first row via `mysqli_fetch_array` | `dash.php`, `user.php` | **SQLi** (`$loc` unescaped) |
| `getBackupData` | `getBackupData($conn, $table)` | `SELECT * FROM $table ORDER BY id DESC LIMIT 10` → returns `mysqli_result` | `backup.php` | Unvalidated table name; filtering `"Database Backup Done"` in PHP means fewer than 10 (or 0) rows may show if other logs exist |
| `logthis` | `logthis($conn, $id, $date, $time, $usertype, $userid, $action)` | `INSERT INTO log (...) VALUES (...)` → returns bool/result | `process/admin/backup.php` *(unreachable due to prior `exit;`)* | **SQLi** (all values interpolated directly) |

---

### `functions/general.php`
| Function | Signature | Behavior | Callers | Issues |
|---|---|---|---|---|
| `getsl` | `getsl($conn, $id, $table)` | `SELECT MAX($id) FROM $table` → returns `max + 1` (or `1` if empty) | `main.php`, `process.php`, `usr_process.php`, `backup.php` | **Race condition** under concurrent requests; duplicate PK errors possible. Should use MySQL `AUTO_INCREMENT`. |

---

## 2. Custom JavaScript Functions

| File | Function | Behavior | Issues |
|---|---|---|---|
| `assets/js/custom.js` | `showNotification(from, align, message, color)` | Wraps `$.notify()` with `add_alert` icon and 3000ms delay | XSS if callers pass unescaped user data into `message` |
| `assets/js/analogclock.js` | `clock()` | Updates CSS rotation of `.chour-hand`, `.cminute-hand`, `.csecond-hand`, `.cdate`, `.cday` every 100ms via `setInterval("clock()", 100)` | Runs on `dash.php` even when analog clock is not rendered (`clockEl` is `undefined` → JS TypeError!). Off-by-one: `if (month < 9)` skips zero-padding September (`9`). Uses eval-style string in `setInterval`. |
| `assets/js/clock.js` | `drawClock()`, `drawFace()`, `drawNumbers()`, `drawTime()`, `drawHand()` | Canvas analog clock drawing functions | `canvas` element `#canvas` doesn't exist in `user.php` → throws `TypeError` on load, blocking `startTime()`! |
| `assets/js/clock.js` | `startTime()`, `checkTime(i)` | Digital clock/date updater for `#clock` and `#date` in `user.php` | Never runs if top-level `document.getElementById("canvas").getContext("2d")` crashes first |

---

## 3. Custom CSS Files
- `assets/css/custom.css` (275 lines): Layout tweaks, `.card-login`, `.chat_container`, `.label-*`, `.idle`, `.new-arrivals`, quote card (`.qcard`, `.card-block2`). Contains invalid `//card quote` single-line CSS comment on line 202.
- `assets/css/main.css` (233 lines): Styles for legacy kiosk `user.php` (gradient header/footer, `#clockdate`, `.usn_input`).
- `assets/css/clock.css` (144 lines): Analog clock dial/hand styles (`.analogclock`, `.cdate`, `.cday`, `.cdiallines`). Minor typo `lefT: 50%` and duplicate `left`/`margin-left` rules in `.cinfo`.

---

## 4. File-by-File PHP Endpoint Inventory

### Authentication & Session
- `functions/access.php`: Checks `$_SESSION['user_id']` (redirects to `login.php` + `exit()`) and checks `in_array($acc_code, $_SESSION['user_access'])` (redirects to `index.php` — **missing `exit()`**!).
- `functions/signout.php`: `session_start(); session_destroy(); header("Location:../login.php?msg=2");` (no cookie clearing, no `exit`).
- `login.php`: Login form with username, password, location dropdown populated from `loc` table + hardcoded `Master`. Loads external Razorpay checkout script on login screen!
- `login_verify.php`: Validates login using `sha1()` against `users` table (prepared statement). Sets session variables and redirects by role/location (`Master`→`index.php`, `Admin`→`index.php`, `User`→`dash.php`).

### Kiosk Interfaces
- `dash.php`: Primary gate kiosk UI. Calls `process/operations/main.php` and `process/operations/stats.php`. Displays banner or library name + active mode (`news`, `newarrivals`, `quote`, `clock`) on left; barcode input, patron photo/name/status/messages or 4 live stat cards on right. Redirects back to hardcoded `/inout/dash.php` after animation ends!
- `user.php`: Legacy alternate kiosk UI. Calls `main.php` and `stats.php`. Escapes output with `htmlspecialchars()`. Loads `clock.js` (which crashes because `#canvas` is missing).

### Process Handlers (Backend Action Endpoints)
- `process/operations/main.php`: Core barcode scan check-in/check-out logic against `koha_library` and `inout`/`tmp2`.
- `process/operations/stats.php`: Queries today's total visits, active male count, active female count, total checked-in, and 3 random category counts (`$extraCount`, never displayed).
- `process/operations/process.php`: Handles `POST updateDash`, `POST basic`, `POST location`, `POST addnews`, `GET nid&status&loc`. **Zero auth checks.**
- `process/admin/usr_process.php`: Handles `POST addRole`, `GET delrole`, `POST editRole`, `POST addUser`, `POST editUser`, `GET deluser`. Uses `password_hash()` (incompatible with `login_verify.php`'s `sha1()`!). **Zero auth checks.**
- `process/admin/backup.php`: Dumps all tables in `$db` to SQL file, writes to web directory temporarily, streams download, deletes file, then `exit;`. `logthis()` after `exit` is dead code. **Zero auth checks.**

### Admin & Reporting Pages
- `index.php`: Welcome page (`INDEX`). Calls `ob_end_flush()` without `ob_start()`.
- `today.php`: DataTables view of today's entries for `$_SESSION['loc']` (`U02`).
- `register.php`: DataTables view of most recent 500 entries for `$_SESSION['loc']` (`U03`).
- `notice.php`: Form to add a notice + list of last 5 notices with status toggle link (`N01`).
- `setup.php`: Basic config form, Add Location form, Main Screen mode radio form, current settings/locations display (`S01`).
- `reports.php`: 3 report forms (Datewise, Studentwise, Statistical) + Master location switcher (`$acc_code = ""` **bug**!).
- `report.php`: Executes the 3 reports and renders DataTables (`R01`).
- `backup.php`: Download button linking to `process/admin/backup.php` + backup history table (`R01`).
- `user_mgnt.php`: Users list + Add User form + Roles list (edit/delete role links commented out) (`A02`).
- `edit_user.php`: Edit single user form (`A02`). Copy-paste bug: `$title = "Edit Role"`.
- `edit_role.php`: Edit single role form (`A02`). Reads wrong column names (`role`, `description`, `permissions` instead of `rname`, `rdesc`, `acc_code`).
- `blank.php`: Unused template skeleton (`$acc_code = ""`).

### Layout Templates
- `template/header.php`: Shared `<head>`, conditionally loads DataTables when `$table` is truthy.
- `template/sidebar.php`: Role-gated sidebar menu + top navbar with logout button.
- `template/footer.php`: Shared footer, JS plugins, DataTables init with per-column dropdown filters and Copy/Excel/PDF/ColVis buttons referencing global JS `printMsg`.
