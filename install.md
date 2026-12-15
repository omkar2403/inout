# In Out Management System — Installation Guide

## Quick Install (Recommended — One Command)

For Ubuntu / Debian servers already running **Koha**, copy and paste this **single command** into your terminal:

```bash
curl -fsSL https://raw.githubusercontent.com/omkar2403/inout/master/install.sh | sudo bash
```

The installer will automatically:
1. Check your server and auto-detect your Koha database (read-only).
2. Install only missing PHP extensions (without upgrading PHP or touching Koha).
3. Create a separate `inout` database and import all tables & migrations.
4. Create a dedicated read-only MySQL user (`inout_app`) with a random password.
5. Configure Apache cleanly via `/etc/apache2/conf-available/inout.conf` and run a self-test.

### How We Protect Koha
- **Zero edits to Koha**: Never modifies `/etc/koha/*`, Koha's intranet, or Koha's VirtualHost files.
- **Read-only 4-table access**: `inout_app` gets **`SELECT`-only** access to just `borrowers`, `patronimage`, `categories`, and `branches`. It cannot alter or delete Koha data.
- **Safe to re-run**: Preserves existing `inout` data and `functions/dbconn.local.php`.
- **Clean uninstall**: Run `sudo bash /usr/share/koha/opac/htdocs/inout/uninstall.sh` anytime (keeps your logs by default and never touches Koha).

### Optional Installer Flags
```bash
sudo bash install.sh --koha-db=koha_library --app-db=inout --install-dir=/usr/share/koha/opac/htdocs/inout --yes
```

---

## Accessing the System

Open in your browser:

- **http://localhost/inout/login.php** (or replace `localhost` with your server IP)

### Default Login Accounts
> **Important:** Change these default passwords immediately after your first login using **Change Password** in the sidebar.

| Role | Username | Password | Location |
|---|---|---|---|
| **Master** | `master` | `superuser` | `Master` |
| **Library Admin** | `admin` | `library` | Your library name |
| **Gate Operator** | `user` | `123456` | Your library name |

---

## Manual Installation (For System Administrators)

<details>
<summary>Expand manual step-by-step instructions</summary>

1. **Install required PHP extensions** (matching your existing PHP version):
   ```bash
   sudo apt-get install -y git curl php-mysql php-gd php-mbstring php-intl php-zip php-xml
   sudo a2enmod rewrite headers
   ```
2. **Clone into `/usr/share/koha/opac/htdocs/inout`**:
   ```bash
   sudo git clone --depth 1 https://github.com/omkar2403/inout.git /usr/share/koha/opac/htdocs/inout
   sudo chown -R www-data:www-data /usr/share/koha/opac/htdocs/inout
   ```
3. **Create the `inout` database and import schema + migrations**:
   ```bash
   sudo mysql -e "CREATE DATABASE inout CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   sudo mysql inout < /usr/share/koha/opac/htdocs/inout/DB/inout.sql
   sudo mysql inout < /usr/share/koha/opac/htdocs/inout/DB/migrations/v7_upgrade.sql
   sudo mysql inout < /usr/share/koha/opac/htdocs/inout/DB/migrations/v8_features.sql
   ```
4. **Create a least-privilege MySQL user** (replace `STRONG_PASSWORD` and `koha_library`):
   ```sql
   CREATE USER 'inout_app'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD';
   GRANT ALL PRIVILEGES ON `inout`.* TO 'inout_app'@'localhost';
   GRANT SELECT ON `koha_library`.`borrowers`   TO 'inout_app'@'localhost';
   GRANT SELECT ON `koha_library`.`patronimage` TO 'inout_app'@'localhost';
   GRANT SELECT ON `koha_library`.`categories`  TO 'inout_app'@'localhost';
   GRANT SELECT ON `koha_library`.`branches`    TO 'inout_app'@'localhost';
   FLUSH PRIVILEGES;
   ```
5. **Configure database connection**:
   ```bash
   sudo cp /usr/share/koha/opac/htdocs/inout/functions/dbconn.example.php \
           /usr/share/koha/opac/htdocs/inout/functions/dbconn.local.php
   sudo nano /usr/share/koha/opac/htdocs/inout/functions/dbconn.local.php
   sudo chown root:www-data /usr/share/koha/opac/htdocs/inout/functions/dbconn.local.php
   sudo chmod 640 /usr/share/koha/opac/htdocs/inout/functions/dbconn.local.php
   ```
6. **Add standalone Apache config and reload**:
   ```bash
   sudo tee /etc/apache2/conf-available/inout.conf >/dev/null <<'EOF'
   Alias /inout /usr/share/koha/opac/htdocs/inout
   <Directory /usr/share/koha/opac/htdocs/inout>
       Options -Indexes +FollowSymLinks
       AllowOverride All
       Require all granted
   </Directory>
   EOF
   sudo a2enconf inout
   sudo apache2ctl configtest && sudo systemctl reload apache2
   ```

</details>
