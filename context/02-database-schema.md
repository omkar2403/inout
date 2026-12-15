# Database Schema Context

The application connects to **two** MySQL databases configured in `functions/dbconn.php`:
1. **`inout`** (`$conn`) — Application-owned database (default `"inout"` in `dbconn.php`; `"lib"` in `install.md`).
2. **`koha_library`** (`$koha`) — External Koha ILS database (read-only by this app).

---

## 1. Application Database: `inout` (from `DB/inout.sql`)

### Table `inout` (Gate entry/exit records)
Engine: `InnoDB`, Charset: `latin1` *(mismatch with `utf8mb4` connection)*
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `sl` | `int(50)` | NO | — | **PRIMARY KEY**, **NOT `AUTO_INCREMENT`** (uses `getsl()`) |
| `cardnumber` | `varchar(15)` | NO | — | Patron barcode (`updatedb.txt` expands to `varchar(30)`) |
| `name` | `varchar(50)` | NO | — | Concatenated title + firstname + surname from Koha |
| `gender` | `varchar(20)` | NO | — | Koha `borrowers.sex` (`M`/`F`/etc.) |
| `date` | `date` | NO | — | Entry date (`Y-m-d`) |
| `entry` | `time` | NO | — | Entry time (`H:i:s`) |
| `exit` | `time` | NO | `'00:00:00'` | Set to `libtime` on check-in, updated on check-out |
| `status` | `varchar(10)` | NO | — | `'IN'` or `'OUT'` |
| `loc` | `varchar(30)` | NO | `''` | Location name (`updatedb.txt` expands to `varchar(100)`) |
| `cc` | `varchar(100)` | NO | `''` | Patron category description |
| `branch` | `varchar(100)` | NO | `''` | Patron branch name |
| `sort1` | `varchar(30)` | NO | `''` | Koha `borrowers.sort1` |
| `sort2` | `varchar(30)` | NO | `''` | Koha `borrowers.sort2` |
| `email` | `varchar(120)` | NO | `''` | Koha `borrowers.email` |
| `mob` | `varchar(20)` | NO | `''` | Koha `borrowers.mobile` |

**Missing indexes**: No indexes on `date`, `cardnumber`, `loc`, `status`, `(date, loc, status)`, or `(cardnumber, date, status)`. Every kiosk scan and report triggers full table scans.

---

### Table `loc` (Library locations / gates)
Engine: `InnoDB`, Charset: `latin1`
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int(11)` | NO | — | **PRIMARY KEY**, `AUTO_INCREMENT` (yet `process.php` still uses `getsl()`) |
| `loc` | `varchar(30)` | NO | — | Location name (`updatedb.txt` expands to `varchar(100)`) |

No `UNIQUE` constraint on `loc`.

---

### Table `log` (Audit / backup log)
Engine: `InnoDB`, Charset: `utf8`
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int(11)` | NO | — | **PRIMARY KEY**, **NOT `AUTO_INCREMENT`** |
| `date` | `varchar(20)` | NO | — | Date stored as string |
| `time` | `varchar(20)` | NO | — | Time stored as string (`His` in `backup.php`) |
| `usertype` | `varchar(100)` | NO | `''` | Role name |
| `userid` | `varchar(20)` | NO | — | User ID |
| `action` | `varchar(100)` | NO | `''` | e.g., `"Database Backup Done"` |

---

### Table `news` (Kiosk notices)
Engine: `InnoDB`, Charset: `utf8`
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int(11)` | NO | — | **PRIMARY KEY**, **NOT `AUTO_INCREMENT`** |
| `edate` | `varchar(20)` | NO | — | Publish date string (`Y-m-d`) |
| `nhead` | `varchar(50)` | NO | — | Notice heading |
| `nbody` | `varchar(600)` | NO | — | Notice body text |
| `nfoot` | `varchar(50)` | NO | — | Notice footer |
| `status` | `varchar(10)` | NO | — | `'Yes'` or `'No'` (only one `'Yes'` per location) |
| `loc` | `varchar(100)` | NO | `''` | Target location |

---

### Table `roles` (RBAC roles)
Engine: `InnoDB`, Charset: `utf8`
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int(10)` | NO | — | **PRIMARY KEY**, **NOT `AUTO_INCREMENT`** |
| `rname` | `varchar(30)` | NO | — | **UNIQUE KEY** |
| `rdesc` | `varchar(100)` | NO | — | Role description |
| `acc_code` | `varchar(200)` | NO | — | Semicolon-delimited access codes |

Seed rows:
- `(1, 'Master', 'Superuser', 'INDEX;S01;A02;R01;N01;R01;')`
- `(2, 'User', 'User Dashboard', 'U02;')`
- `(3, 'Admin', 'Admin ', 'INDEX;R01;U02;U03;')`

---

### Table `setup` (Key-value configuration)
Engine: `InnoDB`, Charset: `latin1`
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `var` | `varchar(100)` | YES | NULL | **No PRIMARY KEY or UNIQUE index** |
| `value` | `varchar(100)` | YES | NULL | Setting value |

Seed rows: `cname` (`College Name here`), `libtime` (`20:30:00`), `noname` (`USN`), `sessiontime` (`7200` — **unused in code**), `banner` (`false`), `activedash` (`quote`).

---

### Table `tmp1` (Temporary scratch table for Short Student Report)
Engine: `InnoDB`, Charset: `latin1`
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `date` | `date` | NO | — | Entry date |
| `secs` | `int(10)` | NO | — | Duration in seconds |

**Concurrency bug**: Shared global table populated and then `TRUNCATE`d by `report.php` during student short reports. Concurrent users corrupt each other's reports.

---

### Table `tmp2` (10-second barcode scan cooldown)
Engine: `InnoDB`, Charset: `latin1`
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `usn` | `varchar(30)` | NO | — | Recently scanned cardnumber |
| `time` | `timestamp` | NO | `CURRENT_TIMESTAMP` | Scan timestamp |

---

### Table `tmp3` (Unused table)
Engine: `InnoDB`, Charset: `latin1`
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `date` | `varchar(30)` | NO | `''` | Never referenced in codebase |
| `day` | `varchar(30)` | NO | `'CURRENT_TIMESTAMP'` | Literal string default |
| `loc` | `varchar(100)` | NO | — | — |
| `category` | `varchar(100)` | YES | NULL | — |
| `num` | `varchar(30)` | YES | NULL | — |

---

### Table `users` (Admin/operator accounts)
Engine: `InnoDB`, Charset: `utf8`
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | `int(10)` | NO | — | **PRIMARY KEY**, **NOT `AUTO_INCREMENT`** |
| `username` | `varchar(20)` | NO | — | **UNIQUE KEY** |
| `fname` | `varchar(30)` | NO | — | Full display name |
| `pass` | `varchar(100)` | NO | — | Password hash (SHA-1 in seed, bcrypt in `usr_process.php`!) |
| `role` | `int(10)` | NO | — | References `roles.id` (no FK constraint) |
| `active` | `int(2)` | NO | — | `1` = active, `0` = deactivated |
| `llogin` | `varchar(20)` | NO | — | Last login string (never updated on login!) |

---

## 2. Schema Drift: `DB/inout.sql` vs `updatedb.txt`
- `updatedb.txt` widens `inout.cardnumber` from `varchar(15)` to `varchar(30)`.
- `updatedb.txt` widens `inout.loc` and `loc.loc` from `varchar(30)` to `varchar(100)`.
- `DB/inout.sql` was exported with the **narrower** widths (`varchar(15)` and `varchar(30)`), risking silent truncation or SQL strict-mode errors on fresh installs.

---

## 3. External Koha Tables Referenced (`$koha` in `process/operations/main.php`)
| Table | Columns Read | Filter |
|---|---|---|
| `borrowers` | `title`, `firstname`, `surname`, `borrowernumber`, `sex`, `categorycode`, `branchcode`, `sort1`, `sort2`, `mobile`, `email` | `cardnumber = '$usn' AND dateexpiry > '$date'` |
| `patronimage` | `imagefile` | `borrowernumber = '$data1[1]'` |
| `categories` | `description` | `categorycode = '$data1[3]'` |
| `branches` | `branchname` | `branchcode = '$data1[4]'` |
