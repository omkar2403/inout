# One-Command Safe Installer Implementation Plan

## Goal
Provide a **single copy-paste command** for non-technical library staff to install **In Out Management System** on an existing Koha server (Ubuntu/Debian + Apache2 + MySQL/MariaDB):

```bash
curl -fsSL https://raw.githubusercontent.com/omkar2403/inout/master/install.sh | sudo bash
```

---

## Core Safety Principles (Protecting Koha)

1. **Zero Modifications to Koha Files or Config**: Never edit, move, or overwrite anything in `/etc/koha/`, `/usr/share/koha/intranet/`, or Koha's Apache VirtualHosts.
2. **Least-Privilege Read-Only Koha DB User**:
   - Create a **dedicated** MySQL user (`inout_app@localhost`) with a randomly generated strong password (never reuse or modify Koha's own DB user or root).
   - Grant `ALL PRIVILEGES` **only** on the new `inout` database.
   - Grant **`SELECT`-only** privileges **only** on the 4 required Koha tables:
     - `<koha_db>.borrowers`
     - `<koha_db>.patronimage`
     - `<koha_db>.categories`
     - `<koha_db>.branches`
   - Even if the app were compromised, **it is physically impossible for it to modify or delete Koha data**.
3. **Never Break System Packages or Apache**:
   - Do **not** run `apt-get upgrade` or change the default PHP version / PPA.
   - Only install missing PHP extensions (`php-mysql`, `php-gd`, `php-mbstring`, `php-intl`, `php-zip`, `libapache2-mod-php`) and `git`/`curl` **if not already present**.
   - Run `apache2ctl configtest` **before** reloading Apache; use graceful `systemctl reload apache2` (never a hard stop).
4. **Idempotent & Non-Destructive**:
   - If `inout` database already exists, **do not drop or overwrite it** — offer to skip DB import or apply only pending migrations (`v7_upgrade.sql`, `v8_features.sql`).
   - If `/usr/share/koha/opac/htdocs/inout` already exists, back it up (`.bak-TIMESTAMP`) before updating, and preserve existing `functions/dbconn.local.php`.
5. **Pre-Flight Checks & Rollback**:
   - Verify root/sudo privileges, OS (Debian/Ubuntu), Apache2 running, MySQL/MariaDB running, and disk space before making any changes.
   - Trap errors (`set -euo pipefail`) and print a plain-English explanation + rollback instructions if anything fails.

---

## Installer Architecture

```mermaid
flowchart TD
    S["1. Pre-flight Checks\n(OS, sudo, Apache, MySQL, disk)"] --> D["2. Auto-Detect Koha DB (Read-Only)\n(Parse /etc/koha/sites/*/koha-conf.xml)"]
    D --> P["3. Check/Install Missing Deps Only\n(git, curl, php-mysql, php-gd, ...)"]
    P --> F["4. Deploy App Code\n(/usr/share/koha/opac/htdocs/inout)"]
    F --> DB["5. Safe MySQL Setup\n(Create inout DB + read-only Koha GRANTs)"]
    DB --> M["6. Import Schema & Migrations\n(inout.sql + v7 + v8 + secure password prompts)"]
    M --> C["7. Write functions/dbconn.local.php\n(chmod 640, www-data group)"]
    C --> A["8. Permissions + apache2ctl configtest\n+ graceful reload"]
    A --> V["9. Self-Test & Print Summary\n(health.php, login URL, credentials)"]
```

---

## Step-by-Step Implementation Plan

### Step 1: Create `install.sh` (Main One-Command Installer)
A single, readable, POSIX-safe Bash script (`#!/usr/bin/env bash`, `set -euo pipefail`) committed at the repository root:

1. **Interactive vs Non-Interactive Flags**:
   - Support optional env/CLI overrides for advanced users (`--koha-db=`, `--app-db=`, `--install-dir=`, `--yes`), while defaulting to zero-question auto-detection for non-technical users.
2. **Pre-Flight Checks**:
   - Check `$EUID -eq 0`.
   - Confirm Debian/Ubuntu via `/etc/os-release`.
   - Confirm `mysql` (or `mariadb`) client & running service.
   - Confirm `apache2` service exists and is active.
   - Confirm at least 200 MB free disk space on `/usr/share/koha/opac/htdocs`.
3. **Read-Only Koha Database Auto-Detection**:
   - Scan `/etc/koha/sites/*/koha-conf.xml` **read-only**.
   - Extract `<database>` tag(s).
     - If 1 instance found → auto-select it and display it for confirmation.
     - If multiple instances found → present a simple numbered menu (`1) library`, `2) branch`).
     - If none found → prompt user to type Koha DB name (and verify it exists with `SHOW DATABASES LIKE ...`).
   - Verify the 4 required tables exist in that Koha DB (`borrowers`, `patronimage`, `categories`, `branches`) using read-only `SHOW TABLES`.
4. **Minimal Dependency Installation**:
   - Check each package with `dpkg -s` / `command -v` before calling `apt-get install -y`.
   - Only check/install: `git`, `curl`, `php`, `libapache2-mod-php`, `php-mysql`, `php-gd`, `php-mbstring`, `php-intl`, `php-zip`, `php-xml`.
   - Detect active PHP version dynamically (`php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;'`) so we never pull in a conflicting PHP version.
   - Enable `mod_rewrite` and `mod_headers` (only if disabled) so `.htaccess` security rules work immediately.
5. **Safe Application Deployment**:
   - Default install path: `/usr/share/koha/opac/htdocs/inout`.
   - If directory already exists:
     - Preserve `functions/dbconn.local.php` and `assets/img/banner.png`.
     - Create timestamped backup `/tmp/inout_backup_<ts>.tar.gz` before updating via `git pull` (or fresh clone).
   - Set secure ownership & permissions:
     - Directories: `755`, Files: `644`, Owner: `www-data:www-data`.
     - `functions/dbconn.local.php`: `640` (`root:www-data`).
6. **Least-Privilege Database Provisioning**:
   - Authenticate to MySQL using Unix socket (`sudo mysql` on standard Ubuntu/Debian MariaDB/MySQL) — falls back to prompting for MySQL root password **only** if socket auth fails.
   - Create `inout` database (`utf8mb4_unicode_ci`) with `CREATE DATABASE IF NOT EXISTS`.
   - If `inout.inout` table does **not** exist yet:
     - Import `DB/inout.sql`.
     - Apply `DB/migrations/v7_upgrade.sql` and `DB/migrations/v8_features.sql`.
     - Optionally create first Library Location (prompt: e.g., `"Main Library"`).
   - Generate random 24-character password (`openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 24`) for `inout_app`@`localhost`.
   - Execute exact minimal grants:
     ```sql
     CREATE USER IF NOT EXISTS 'inout_app'@'localhost' IDENTIFIED BY '<random_pass>';
     ALTER USER 'inout_app'@'localhost' IDENTIFIED BY '<random_pass>';
     GRANT ALL PRIVILEGES ON `inout`.* TO 'inout_app'@'localhost';
     GRANT SELECT ON `<koha_db>`.`borrowers`   TO 'inout_app'@'localhost';
     GRANT SELECT ON `<koha_db>`.`patronimage` TO 'inout_app'@'localhost';
     GRANT SELECT ON `<koha_db>`.`categories`  TO 'inout_app'@'localhost';
     GRANT SELECT ON `<koha_db>`.`branches`    TO 'inout_app'@'localhost';
     FLUSH PRIVILEGES;
     ```
   - **Never** runs `GRANT ALL` on `<koha_db>` or touches any other Koha table.
7. **Generate `functions/dbconn.local.php` & Random QR Secret**:
   - Write generated credentials + random `qr_secret` + detected timezone (read from `/etc/timezone`, defaulting to `Asia/Kolkata`).
8. **Apache Validation & Graceful Reload**:
   - Run `apache2ctl configtest` first.
   - Ensure `AllowOverride All` applies to `/usr/share/koha/opac/htdocs/inout` via a **separate, self-contained** `/etc/apache2/conf-available/inout.conf` (`a2enconf inout`) — **never editing Koha's own VirtualHost file**!
   - Run `systemctl reload apache2`.
9. **Post-Install Self-Test & User-Friendly Summary**:
   - Run `curl -sf http://localhost/inout/api/health.php` and verify `{"ok":true,"app":true,"koha":true}`.
   - Verify `.htaccess` returns `403` for `http://localhost/inout/DB/inout.sql`.
   - Print a clear box with:
     - Live URL (`http://<server-ip>/inout/login.php`)
     - Default logins (`master`, `admin`, `user`) + reminder to change passwords immediately
     - Uninstall command (`sudo bash /usr/share/koha/opac/htdocs/inout/uninstall.sh`)
     - Log file path (`/var/log/inout-install.log`).

### Step 2: Create `uninstall.sh` (Clean Removal Without Touching Koha)
A matching companion script that cleanly removes only what `install.sh` created:
- Disables & removes `/etc/apache2/conf-available/inout.conf` + graceful reload.
- Removes `inout_app`@`localhost` MySQL user.
- Optionally backs up & drops `inout` DB (defaults to **No / keep data** unless confirmed).
- Removes `/usr/share/koha/opac/htdocs/inout`.
- **Never** touches any Koha files, Koha DB, or Apache Koha configs.

### Step 3: Optional Web-Based First-Run Wizard (For Changing Default Passwords)
After the one-command install finishes, on first `master` login:
- Detect if default `master` password is still active and prompt the librarian to set a new strong password, library name, closing time, and first gate location in one clean screen.

### Step 4: Rewrite `install.md` for Non-Technical Users
Update [install.md](file:///Users/mac-mini-01/Projects/inout/install.md) so the **very top** shows:
1. **Recommended: One-Command Install** (copy & paste 1 line).
2. **How We Protect Koha** (plain-English 3-bullet reassurance: read-only 4-table DB access, no Koha files edited, clean uninstall).
3. **Manual Installation** (moved to a collapsible/secondary section for sysadmins).

### Step 5: Testing & Verification Matrix
Before publishing `install.sh`, verify using ShellCheck + dry-run / test VM (Ubuntu 22.04 & 24.04 with Koha):
- `shellcheck install.sh uninstall.sh` passes with zero warnings.
- Fresh install test: detects Koha DB, installs only missing packages, `health.php` returns `200`, `.htaccess` returns `403` on `DB/inout.sql`.
- Re-run (idempotency) test: does not overwrite `inout` DB or `dbconn.local.php`.
- Least-privilege proof: log in as `inout_app` and confirm:
  - `SELECT` on `<koha_db>.borrowers` **succeeds**.
  - `DELETE` / `UPDATE` / `DROP` on `<koha_db>.borrowers` **fails with Access Denied**.
  - `SELECT` on `<koha_db>.issues` (unrelated Koha table) **fails with Access Denied**.
- Uninstall test: confirms Koha OPAC and Staff Client remain 100% functional.

---

## Files to Create / Update
| File | Purpose |
|---|---|
| `install.sh` | One-command safe installer (new) |
| `uninstall.sh` | Clean companion uninstaller (new) |
| `install.md` | Simplified non-technical guide leading with the 1-line command (update) |
| `context/07-one-command-installer-plan.md` | This plan document |
