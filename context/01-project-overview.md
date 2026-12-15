# In Out Management System — Project Overview

## Summary
The **In Out Management System** (v6.0, PHP 8.x compatible target) is a web-based patron entry/exit (gate register) tracking application designed for libraries, reading rooms, and study zones integrated with **Koha ILS**. Patrons scan their barcode ID cards at a kiosk/door interface (`dash.php`), and the system fetches patron details and photo from the Koha MySQL database (`koha_library`) while logging entry/exit timestamps, location, category, branch, and contact info into its own MySQL database (`inout`).

Administrators and Master users access a separate panel (`index.php`, `today.php`, `register.php`, `reports.php`, `report.php`, `notice.php`, `backup.php`, `setup.php`, `user_mgnt.php`) to view live/recent logs, manage notices, configure display settings, export reports (via DataTables Copy/Excel/PDF), back up the database, and manage users/roles.

---

## Tech Stack
| Layer | Technology |
|---|---|
| Backend | Plain PHP (no framework, no Composer), `mysqli` extension |
| Databases | Dual MySQL/MariaDB connections: `inout` (app state) & `koha_library` (read-only patron source) |
| Frontend | Material Dashboard v2.0.2, Bootstrap 4 / Bootstrap Material Design, jQuery, DataTables 1.10.18 (Buttons 1.5.4, JSZip 2.5.0, pdfmake 0.1.36, Responsive 2.2.2), Animate.css, Bootstrap Notify, Bootstrap Selectpicker, Moment.js, SweetAlert2 |
| Assets | Local fonts (Material Icons, FontAwesome, Roboto), local `assets/quotes.json` (4,502 lines), 8 static book cover PNGs (`assets/books/1.png`–`8.png`), banner/login/sidebar images |
| Deployment | Apache + `libapache2-mod-php` typically installed inside `/usr/share/koha/opac/htdocs/inout` |
| Timezone | Hardcoded `Asia/Kolkata` in `functions/dbconn.php` and `login.php` |

---

## Repository Structure
```text
inout/
├── DB/
│   └── inout.sql                  # Base SQL schema & seed data (users, roles, setup)
├── functions/
│   ├── access.php                 # Session & RBAC access-code gate
│   ├── dbconn.php                 # Dual mysqli connections ($conn, $koha) & sanitize()
│   ├── dbfunc.php                 # Database query helpers (12 functions)
│   ├── general.php                # Serial ID generator getsl()
│   └── signout.php                # Session destroy & redirect
├── process/
│   ├── admin/
│   │   ├── backup.php             # SQL dump generator & file download
│   │   └── usr_process.php        # CRUD handlers for users and roles
│   └── operations/
│       ├── main.php               # Gate barcode check-in/check-out core logic
│       ├── process.php            # Setup, location, and notice handlers
│       └── stats.php              # Live daily gate statistics queries
├── template/
│   ├── header.php                 # HTML <head>, CSS/JS includes, conditional DataTables
│   ├── sidebar.php                # Role-gated navigation sidebar & top navbar
│   └── footer.php                 # Footer, JS plugins, DataTables init script
├── assets/
│   ├── css/                       # custom.css, main.css, clock.css + vendored CSS
│   ├── js/                        # custom.js, analogclock.js, clock.js + vendored JS
│   ├── DataTables/                # Vendored DataTables + export plugins
│   ├── books/                     # 1.png..8.png new arrival covers
│   ├── fonts/, img/               # Static fonts and images
│   └── quotes.json                # Quotes dataset for kiosk display
├── index.php                      # Admin/Master landing dashboard
├── login.php                      # Login UI with location selector
├── login_verify.php               # Auth verification & session hydration
├── dash.php                       # Primary gate kiosk interface (v5+ Material UI)
├── user.php                       # Legacy gate kiosk interface (older Bootstrap UI)
├── today.php                      # Today's entries for active location
├── register.php                   # Last 500 entries for active location
├── notice.php                     # Create/toggle location-scoped kiosk notices
├── setup.php                      # Basic config, locations, kiosk screen mode
├── reports.php                    # Report parameter forms + Master location switcher
├── report.php                     # Report execution & DataTables output (3 report types)
├── backup.php                     # Backup download trigger & backup history table
├── user_mgnt.php                  # Users & Roles management tabs
├── edit_user.php                  # Edit single user form
├── edit_role.php                  # Edit single role form (not linked in active UI)
├── blank.php                      # Unused starter template page
├── install.md                     # Manual installation guide
├── README.md                      # Overview & changelog (v5 -> v6)
└── updatedb.txt                   # v4 -> v5 migration SQL notes
```

---

## Architecture & Request Flow

```mermaid
flowchart LR
    Patron["Patron Barcode Scan"] --> Kiosk["dash.php / user.php"]
    Kiosk --> Main["process/operations/main.php"]
    Main -->|Read patron/photo/cat/branch| KohaDB[("koha_library MySQL")]
    Main -->|Read/Write inout & tmp2| AppDB[("inout MySQL")]
    Kiosk --> Stats["process/operations/stats.php"]
    Stats --> AppDB

    Admin["Admin / Master Browser"] --> Login["login.php -> login_verify.php"]
    Login --> AppDB
    Admin --> Pages["index / today / register / reports / report / notice / setup / backup / user_mgnt"]
    Pages --> Access["functions/access.php"]
    Pages --> Proc["process/admin/* & process/operations/process.php"]
    Proc --> AppDB
```

---

## Role-Based Access Control (RBAC)

Default seeded roles in `DB/inout.sql`:

| Role ID | `rname` | `acc_code` | Intended Capabilities |
|---|---|---|---|
| `1` | `Master` | `INDEX;S01;A02;R01;N01;R01;` *(duplicate `R01`)* | Full admin across all locations (`loc = Master`), Setup, User Management, Reports, Backup, Notice |
| `2` | `User` | `U02;` | Gate kiosk operator (`dash.php`), Today's Entry (`today.php`) |
| `3` | `Admin` | `INDEX;R01;U02;U03;` | Location admin: Dashboard, Today, Register, Reports, Backup |

### Access Code Map
| Code | Pages Guarded | Sidebar Item |
|---|---|---|
| `INDEX` | `index.php` | Dashboard (always visible) |
| `U02` | `dash.php`, `today.php` | Today |
| `U03` | `register.php` | Register |
| `N01` | `notice.php` | Notice |
| `R01` | `report.php`, `backup.php` *(missing on `reports.php`!)* | Reports, Backup |
| `S01` | `setup.php` | Setup |
| `A02` | `user_mgnt.php`, `edit_user.php`, `edit_role.php` | User Management |
| `""` (empty) | `reports.php`, `blank.php` *(bug: empty `$acc_code` always fails `in_array()`!)* | — |

### Default Seeded Accounts
| ID | Username | Role | Password Hash Format in `DB/inout.sql` | Documented Password (`install.md`) |
|---|---|---|---|---|
| 1 | `master` | Master (1) | SHA-1 (`8e67bb26...`) | `superuser` |
| 2 | `admin` | Admin (3) | SHA-1 (`00299a40...`) | `library` |
| 3 | `user` | User (2) | SHA-1 (`7c4a8d09...`) | `123456` |

---

## Core Kiosk Check-In / Check-Out Logic (`process/operations/main.php`)
1. Purges `tmp2` cooldown rows older than 10 seconds.
2. Reads `$_GET['id']`, uppercases it as `$usn`.
3. Queries Koha `borrowers` (requiring `dateexpiry > $date`), `patronimage`, `categories`, and `branches`.
4. If patron is not found or expired → `$msg = "3"` (Invalid/Expired).
5. If patron has an active row in `inout` (`date = today` AND `status = 'IN'`):
   - If in `tmp2` cooldown → `$msg = "2"` (Wait 10 seconds to check out).
   - Else if active row's `loc != $_SESSION['locname']` → closes old row (`status='OUT'`, `exit=now`), inserts new `IN` row at current location, logs `tmp2`, `$msg = "1"`.
   - Else (same location) → closes row (`status='OUT'`, `exit=now`), computes duration with `SUBTIME(exit, entry)`, logs `tmp2`, `$msg = "4"`.
6. If patron does NOT have an active `IN` row today:
   - If in `tmp2` cooldown → `$msg = "5"` (Wait 10 seconds to check in).
   - Else → inserts new `IN` row with `exit = $_SESSION['libtime']` (default closing time), logs `tmp2`, `$msg = "1"`.
