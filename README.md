<div align="center">

<img src="assets/img/banner.png" alt="In Out Management System Banner" width="720" />

# In Out Management System

**A fast, Koha-integrated gate register and patron analytics system for libraries, reading rooms, and study zones.**

[![Version](https://img.shields.io/badge/version-v7.0-e91e63?style=for-the-badge)](CHANGELOG.md)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](composer.json)
[![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-read--only%20Koha-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](#how-koha-is-protected)
[![Koha](https://img.shields.io/badge/Koha-ILS%20Integrated-009688?style=for-the-badge)](https://www.koha-community.org/)
[![License](https://img.shields.io/badge/License-CC%20BY--NC%204.0-orange?style=for-the-badge)](docs/CC_License.html)

[![One-Command Install](https://img.shields.io/badge/Install-One%20Command-28a745?style=flat-square&logo=gnubash&logoColor=white)](#-quick-start-one-command-install)
[![Demo Video](https://img.shields.io/badge/Demo-YouTube-FF0000?style=flat-square&logo=youtube&logoColor=white)](https://www.youtube.com/watch?v=1LqqwKYamHc)
[![Support](https://img.shields.io/badge/Support-Ticket%20System-2196F3?style=flat-square)](https://ticket.playtech.in/)
[![Buy Me a Coffee](https://img.shields.io/badge/Buy%20Me%20a%20Coffee-Support-FFDD00?style=flat-square&logo=buymeacoffee&logoColor=black)](https://rzp.io/l/ta9LROfv7N)

<p>
  <a href="#-quick-start-one-command-install">Quick Start</a> •
  <a href="#-features">Features</a> •
  <a href="#-architecture">Architecture</a> •
  <a href="#-default-accounts">Accounts</a> •
  <a href="#-display-customization">Customization</a> •
  <a href="#-changelog">Changelog</a> •
  <a href="#-support--author">Support</a>
</p>

</div>

---

## ⚡ Quick Start (One-Command Install)

For **Ubuntu / Debian** servers already running **Koha**, paste this single command into your terminal:

```bash
curl -fsSL https://raw.githubusercontent.com/omkar2403/inout/master/install.sh | sudo bash
```

> [!TIP]
> After installation finishes, open `http://<server-ip>/inout/login.php` in your browser and you're ready to scan barcodes! Need manual steps or installer flags? See **[install.md](install.md)**.

### 🛡️ How Koha Is Protected

> [!IMPORTANT]
> This application uses **read-only direct MySQL access** (because Koha's REST API does not cover all required gate-register workflows) and is designed so it **cannot harm Koha or its database**:

| Guarantee | What the Installer Does |
| :--- | :--- |
| **Zero Koha file edits** | Never modifies `/etc/koha/*`, Koha's intranet, or Koha's Apache VirtualHosts. |
| **Least-privilege DB user** | Creates a dedicated `inout_app@localhost` user with a random 24-character password. |
| **Read-only on 4 tables** | Grants **`SELECT` only** on `borrowers`, `patronimage`, `categories`, and `branches`. Zero write/delete access. |
| **No risky upgrades** | Never runs `apt-get upgrade` or changes your system PHP version. |
| **Idempotent & reversible** | Safe to re-run (preserves existing data). Clean removal via `sudo bash /usr/share/koha/opac/htdocs/inout/uninstall.sh`. |

---

## ✨ Features

<table>
  <tr>
    <td width="50%" valign="top">
      <h3>🖥️ AJAX Barcode Kiosk (<code>dash.php</code>)</h3>
      <ul>
        <li>No-reload barcode &amp; HMAC-signed QR scanning (<code>qr:&lt;CARD&gt;.&lt;EXP&gt;.&lt;SIG&gt;</code>)</li>
        <li>Patron photo, IN/OUT status, stay duration &amp; Web Audio chimes</li>
        <li>Koha warnings for restricted (<code>debarred</code>) or expiring-soon cards</li>
        <li>10-second cooldown with a visual countdown ring</li>
        <li>Dark Mode toggle &amp; live DB health indicator</li>
        <li>Offline PWA scan queue (<code>localStorage</code> + Service Worker)</li>
        <li>Rotating modes: Quotes, Analog Clock, New Arrivals &amp; Notices</li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <h3>📊 Analytics Dashboard (<code>index.php</code>)</h3>
      <ul>
        <li>Live KPI cards: Currently Inside, Today's Visits, Unique Visitors, M/F split</li>
        <li>Hourly footfall bar chart (Chartist)</li>
        <li>Top patron categories breakdown</li>
        <li>Currently checked-in table with manual check-out &amp; <strong>Undo</strong></li>
        <li>One-click <strong>Auto-Checkout</strong> for overdue open sessions</li>
        <li>Printable <strong>Emergency Muster List</strong> (<code>muster.php</code>)</li>
      </ul>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <h3>📑 Reports &amp; Public API</h3>
      <ul>
        <li>Datewise, Studentwise (Short &amp; Detailed) &amp; Statistical reports</li>
        <li><strong>Category &amp; Branch Summary</strong> (visits, unique, avg stay)</li>
        <li><strong>Peak Hours Heatmap</strong> (weekday × hour matrix)</li>
        <li><strong>Overstay Report</strong> (configurable minimum hours)</li>
        <li>Server-side paginated Register + streaming CSV export</li>
        <li>CORS-enabled live occupancy feed (<code>api/occupancy.php</code>)</li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <h3>🔒 Security &amp; Operations</h3>
      <ul>
        <li>RBAC roles (Master, Admin, Operator) &amp; Audit Log (<code>audit_log.php</code>)</li>
        <li>Prepared statements, CSRF tokens &amp; XSS escaping</li>
        <li><code>password_hash()</code> with transparent legacy SHA-1 upgrade</li>
        <li>Self-service password change (<code>profile.php</code>)</li>
        <li><code>.htaccess</code> blocking internal folders &amp; sensitive files</li>
        <li>CLI tools for auto-checkout, PII anonymization &amp; daily digest</li>
      </ul>
    </td>
  </tr>
</table>

---

## 🏗️ Architecture

```mermaid
flowchart LR
    Patron["🪪 Patron Barcode / QR"] --> Kiosk["dash.php (AJAX + PWA)"]
    Kiosk --> ScanAPI["api/scan.php"]
    ScanAPI --> Provider["MysqlPatronProvider\n(Single LEFT JOIN)"]
    Provider -->|SELECT only · 4 tables| KohaDB[("Koha DB\n(koha_library)")]
    ScanAPI -->|Read / Write| AppDB[("App DB\n(inout)")]

    Admin["👤 Admin / Master"] --> UI["index · today · register\nreports · setup · audit_log"]
    UI --> AppDB
    Website["🌐 OPAC / Website"] -->|GET JSON| OccAPI["api/occupancy.php"]
    OccAPI --> AppDB
```

---

## 🔑 Default Accounts

> [!WARNING]
> Change all default passwords immediately after your first login using **Change Password** in the sidebar.

| Role | Username | Password | Location | Access |
| :--- | :--- | :--- | :--- | :--- |
| **Master** | `master` | `superuser` | `Master` | All locations, Setup, Users/Roles, Audit Log, Notices, Reports, Backup |
| **Library Admin** | `admin` | `library` | Your location | Dashboard, Today, Register, Reports, Backup |
| **Gate Operator** | `user` | `123456` | Your location | Gate Kiosk (`dash.php`), Today's Entry |

---

## 🎨 Display Customization

<details>
<summary><b>📚 New Arrivals Setup</b></summary>

1. Prepare up to **8** book cover images (`150×200` px, PNG format).
2. Rename them `1.png` through `8.png`.
3. Move them into `assets/books/` (replacing existing images).
4. Log in as **Master** → **Setup** → **Setup - Main Screen** → select **New Arrivals** → **Submit**.

</details>

<details>
<summary><b>🖼️ Banner Setup</b></summary>

- **Via UI (Recommended):** Log in as **Master** → **Setup** → **Upload Banner** (PNG, max 2 MB; auto-optimized to `890×150`).
- **Manual:** Replace `assets/img/banner.png` (`890×150` PNG), then select **Display Banner** in **Setup - Main Screen**.

</details>

<details>
<summary><b>⏰ Optional Cron Jobs</b></summary>

```cron
# Auto-close overdue open sessions daily at 21:00
0 21 * * * /usr/bin/php /usr/share/koha/opac/htdocs/inout/cli/auto_checkout.php

# Print or dispatch daily summary digest at 21:05 (optional INOUT_DIGEST_WEBHOOK)
5 21 * * * /usr/bin/php /usr/share/koha/opac/htdocs/inout/cli/daily_digest.php

# Anonymize email/mobile PII older than 365 days on the 1st of every month
0 2 1 * * /usr/bin/php /usr/share/koha/opac/htdocs/inout/cli/anonymize_pii.php --days=365
```

</details>

<details>
<summary><b>📂 Project Structure</b></summary>

```text
inout/
├── api/                 # JSON endpoints (scan, health, occupancy, patron_history, register_data, export_csv)
├── assets/              # CSS, JS, fonts, images, quotes.json, DataTables, book covers
├── cli/                 # auto_checkout.php, daily_digest.php, anonymize_pii.php
├── context/             # Architecture, schema, audit & implementation plans
├── DB/
│   ├── inout.sql        # Base schema
│   ├── migrations/      # v7_upgrade.sql, v8_features.sql
│   └── seeds/           # Optional mock Koha & inout datasets
├── docs/                # Legacy migration notes & license HTML
├── functions/           # Auth/RBAC, CSRF, DB connections, query helpers
├── process/             # Backend form & backup handlers
├── src/Koha/            # PatronDTO, PatronProviderInterface, Mysql & REST adapters
├── template/            # Shared header, sidebar, footer
├── tests/               # Smoke test suite & installer sandbox harness
├── install.sh           # One-command Koha-safe installer
├── uninstall.sh         # Clean companion uninstaller
├── install.md           # Installation guide
└── CHANGELOG.md         # Complete changelog
```

</details>

<details>
<summary><b>🧪 Testing &amp; Verification</b></summary>

```bash
# Syntax check all custom PHP files
composer lint

# Run automated smoke tests (10 checks)
php tests/run_tests.php

# Run isolated installer sandbox test (14 checks)
bash tests/test_installer_sandbox.sh
```

</details>

---

## 📋 Changelog

> Full release history is available in **[CHANGELOG.md](CHANGELOG.md)**.

### `v7.0` — Latest
- One-command Koha-safe installer (`install.sh`) & uninstaller (`uninstall.sh`) with least-privilege read-only Koha DB user.
- Security overhaul: prepared statements, CSRF tokens, RBAC enforcement, `password_hash()` unification, `.htaccess` hardening, externalized DB config.
- Performance: single-`JOIN` Koha lookup, `AUTO_INCREMENT` PKs, composite indexes, single-query reports, trimmed unused assets, quote caching.
- New features: Analytics Dashboard, AJAX Kiosk (Dark Mode, health dot, countdown ring, offline PWA queue, QR tokens), Muster List, Audit Log, Self-Service Password Change, Server-Side DataTables, CSV export, Occupancy API, Heatmap/Overstay/Category-Branch reports, CLI automation, and CI workflow.

<details>
<summary><b>Previous Releases (v6.0, v5.2, v5.0)</b></summary>

- **v6.0:** Support for PHP 8.x and minor bug fixes.
- **v5.2:** Input field restored (fixed not-showing input field) and minor bug fixes.
- **v5.0:** Added backup system, new UI, New Arrivals display, Random Quotes, News module redesign, Banner, and Analog Clock. Fixed automatic logout after 20 minutes, user ID length, location name error, blank image fix, and 10-second checkout pause.

> [!NOTE]
> No DB migration is needed from `v5.*` → `v6.*`. For `v4.*` → `v5.*`, see [docs/legacy-v4-to-v5.txt](docs/legacy-v4-to-v5.txt). For `v6.*` → `v7.0`, apply `DB/migrations/v7_upgrade.sql` and `DB/migrations/v8_features.sql` (handled automatically by `install.sh`).

</details>

---

## 🚀 Upcoming Updates & Ecosystem

- **Inout Plus App**
- **Client-less Inout App** (Mobile App)
- **Koha Mobile App**
- **Social Community App for Institutions** based on Koha

For demos or inquiries: **+91 8197173097** &nbsp;|&nbsp; **info@playtech.in**

---

## 💬 Support & Author

| Resource | Link |
| :--- | :--- |
| **Author** | [Omkar Kakeru](https://omkar2403.github.io/its_me/) |
| **Support Tickets** | [ticket.playtech.in](https://ticket.playtech.in/) *(create an account for first-time queries)* |
| **Urgent Email Only** | `omkar.kakeru@gmail.com` |
| **Installation Guide** | [writeride.com](https://writeride.com/how-to-install-in-out-management-system/) • [install.md](install.md) |
| **Demo Video** | [Watch on YouTube](https://www.youtube.com/watch?v=1LqqwKYamHc) |
| **PHP Switching Wiki** | [Blank Screen After Installation](https://github.com/omkar2403/inout/wiki/Blank-Screen-After-Installation) |
| **Support Development** | [Buy Me a Coffee](https://rzp.io/l/ta9LROfv7N) |

<div align="center">

Thank you to all library staff and the **Koha Community** for using and supporting this application!

### License

In Out Management System by **Omkar Kakeru** is licensed under a [Creative Commons Attribution-NonCommercial 4.0 International License](docs/CC_License.html).

</div>
