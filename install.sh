#!/usr/bin/env bash
# =============================================================================
# In Out Management System — Safe One-Command Installer for Koha Servers
#
# Safety guarantees:
#   - NEVER modifies /etc/koha/*, Koha intranet files, or Koha VirtualHosts.
#   - NEVER upgrades system packages or changes the default PHP version.
#   - Creates a dedicated MySQL user (inout_app@localhost) with:
#       * ALL PRIVILEGES only on the new `inout` database
#       * SELECT-ONLY privileges only on 4 Koha tables:
#         borrowers, patronimage, categories, branches
#   - Uses a standalone /etc/apache2/conf-available/inout.conf + graceful reload.
#   - Safe to re-run: preserves existing `inout` DB and dbconn.local.php.
#
# Usage:
#   curl -fsSL https://raw.githubusercontent.com/omkar2403/inout/master/install.sh | sudo bash
#
# Optional flags:
#   --koha-db=<name>      Specify Koha database name (skip auto-detect)
#   --app-db=<name>       Specify app database name (default: inout)
#   --install-dir=<path>  Install path (default: /usr/share/koha/opac/htdocs/inout)
#   --repo-url=<url>      Git repository URL
#   --yes                 Non-interactive mode (accept defaults)
# =============================================================================
set -euo pipefail

APP_DB="inout"
APP_USER="inout_app"
KOHA_DB=""
INSTALL_DIR="/usr/share/koha/opac/htdocs/inout"
REPO_URL="https://github.com/omkar2403/inout.git"
ASSUME_YES=0
LOG_FILE="/var/log/inout-install.log"
APACHE_CONF="/etc/apache2/conf-available/inout.conf"

# Parse optional CLI arguments
for arg in "$@"; do
  case "$arg" in
    --koha-db=*)     KOHA_DB="${arg#*=}" ;;
    --app-db=*)      APP_DB="${arg#*=}" ;;
    --install-dir=*) INSTALL_DIR="${arg#*=}" ;;
    --repo-url=*)    REPO_URL="${arg#*=}" ;;
    --yes|-y)        ASSUME_YES=1 ;;
    *) echo "Unknown option: $arg" >&2; exit 1 ;;
  esac
done

# Logging helper (falls back cleanly if /var/log isn't writable)
if touch "$LOG_FILE" 2>/dev/null; then
  exec > >(tee -a "$LOG_FILE") 2>&1
fi

info()  { printf '\n\033[1;34m[INFO]\033[0m %s\n' "$*"; }
ok()    { printf '\033[1;32m[ OK ]\033[0m %s\n' "$*"; }
warn()  { printf '\033[1;33m[WARN]\033[0m %s\n' "$*"; }
fail()  { printf '\n\033[1;31m[ERROR]\033[0m %s\n' "$*" >&2; exit 1; }

on_error() {
  local line="$1"
  printf '\n\033[1;31m[FAILED]\033[0m Installer stopped at line %s.\n' "$line" >&2
  printf 'Koha and its database were NOT modified.\n' >&2
  printf 'Check log file: %s\n' "$LOG_FILE" >&2
}
trap 'on_error $LINENO' ERR

# Validate SQL identifier (prevents any unexpected characters in DB names)
valid_ident() {
  [[ "$1" =~ ^[A-Za-z0-9_]+$ ]]
}

# Prompt helper respecting --yes and non-TTY piped curl execution
prompt_read() {
  local prompt="$1"
  local default="${2:-}"
  local reply=""
  if [[ "$ASSUME_YES" -eq 1 ]]; then
    echo "$default"
    return
  fi
  if [[ -r /dev/tty ]]; then
    read -r -p "$prompt" reply </dev/tty || true
  else
    read -r -p "$prompt" reply || true
  fi
  echo "${reply:-$default}"
}

prompt_secret() {
  local prompt="$1"
  local reply=""
  if [[ -r /dev/tty ]]; then
    read -r -s -p "$prompt" reply </dev/tty || true
    echo "" >/dev/tty
  else
    read -r -s -p "$prompt" reply || true
    echo "" >&2
  fi
  echo "$reply"
}

# -----------------------------------------------------------------------------
# 1. Pre-flight checks
# -----------------------------------------------------------------------------
info "1/8 Running pre-flight checks..."

[[ "$EUID" -eq 0 ]] || fail "Please run with sudo: sudo bash install.sh"
[[ -f /etc/os-release ]] || fail "Unsupported OS (Debian/Ubuntu required)."
valid_ident "$APP_DB" || fail "Invalid app database name: $APP_DB"

. /etc/os-release
case "${ID:-}" in
  ubuntu|debian|linuxmint|pop) ok "Detected OS: ${PRETTY_NAME:-$ID}" ;;
  *) warn "OS '${PRETTY_NAME:-unknown}' is not officially tested (expected Ubuntu/Debian). Continuing carefully." ;;
esac

if command -v mysql >/dev/null 2>&1; then
  MYSQL_BIN="mysql"
elif command -v mariadb >/dev/null 2>&1; then
  MYSQL_BIN="mariadb"
else
  fail "MySQL/MariaDB client not found. Please ensure Koha's database server is installed."
fi
ok "Database client found: $MYSQL_BIN"

command -v apache2ctl >/dev/null 2>&1 || fail "Apache2 not found. This installer targets Apache2 + Koha."
if ! systemctl is-active --quiet apache2; then
  warn "Apache2 is not currently running."
fi

# Check free disk space (>= 200 MB) on parent of INSTALL_DIR
CHECK_DIR="$(dirname "$INSTALL_DIR")"
mkdir -p "$CHECK_DIR"
AVAIL_MB="$(df -Pm "$CHECK_DIR" | awk 'NR==2 {print $4}')"
if [[ "${AVAIL_MB:-0}" -lt 200 ]]; then
  fail "Insufficient disk space in $CHECK_DIR (${AVAIL_MB}MB free, need at least 200MB)."
fi
ok "Disk space OK (${AVAIL_MB}MB available in $CHECK_DIR)"

# -----------------------------------------------------------------------------
# 2. Detect MySQL root authentication (socket first, prompt fallback)
# -----------------------------------------------------------------------------
info "2/8 Checking MySQL/MariaDB access..."

MYSQL_ROOT_CMD=("$MYSQL_BIN")
if ! "${MYSQL_ROOT_CMD[@]}" -e "SELECT 1;" >/dev/null 2>&1; then
  DB_ROOT_PASS="$(prompt_secret "Enter MySQL root password: ")"
  MYSQL_ROOT_CMD=("$MYSQL_BIN" -u root "-p${DB_ROOT_PASS}")
  "${MYSQL_ROOT_CMD[@]}" -e "SELECT 1;" >/dev/null 2>&1 || fail "Could not authenticate to MySQL as root."
fi
ok "MySQL admin connection verified."

# -----------------------------------------------------------------------------
# 3. Auto-detect Koha database (strictly READ-ONLY)
# -----------------------------------------------------------------------------
info "3/8 Detecting Koha database (read-only)..."

if [[ -z "$KOHA_DB" ]]; then
  DETECTED_DBS=()
  if [[ -d /etc/koha/sites ]]; then
    while IFS= read -r conf_file; do
      db_name="$(grep -oE '<database>[^<]+</database>' "$conf_file" | head -n1 | sed -E 's#</?database>##g' | xargs || true)"
      if [[ -n "$db_name" ]]; then
        DETECTED_DBS+=("$db_name")
      fi
    done < <(find /etc/koha/sites -maxdepth 2 -name 'koha-conf.xml' 2>/dev/null | sort)
  fi

  if [[ "${#DETECTED_DBS[@]}" -eq 1 ]]; then
    KOHA_DB="${DETECTED_DBS[0]}"
    ok "Detected Koha database: $KOHA_DB"
    if [[ "$ASSUME_YES" -eq 0 ]]; then
      confirm="$(prompt_read "Use Koha database '$KOHA_DB'? [Y/n]: " "Y")"
      if [[ "$confirm" =~ ^[Nn] ]]; then
        KOHA_DB="$(prompt_read "Enter Koha database name: ")"
      fi
    fi
  elif [[ "${#DETECTED_DBS[@]}" -gt 1 ]]; then
    echo "Multiple Koha instances detected:"
    for i in "${!DETECTED_DBS[@]}"; do
      echo "  $((i+1))) ${DETECTED_DBS[$i]}"
    done
    choice="$(prompt_read "Select Koha database number [1]: " "1")"
    idx=$((choice - 1))
    KOHA_DB="${DETECTED_DBS[$idx]:-${DETECTED_DBS[0]}}"
  else
    KOHA_DB="$(prompt_read "Could not auto-detect Koha DB. Enter Koha database name (e.g. koha_library): ")"
  fi
fi

[[ -n "$KOHA_DB" ]] || fail "Koha database name is required."
valid_ident "$KOHA_DB" || fail "Invalid Koha database name: $KOHA_DB"
[[ "$KOHA_DB" != "$APP_DB" ]] || fail "Safety stop: app DB and Koha DB must NOT be the same!"

# Verify Koha DB and all 4 required tables exist (READ-ONLY)
"${MYSQL_ROOT_CMD[@]}" -NBe "SHOW DATABASES LIKE '${KOHA_DB}';" | grep -qx "$KOHA_DB" \
  || fail "Koha database '$KOHA_DB' does not exist."

for tbl in borrowers patronimage categories branches; do
  if ! "${MYSQL_ROOT_CMD[@]}" -NBe "SHOW TABLES FROM \`${KOHA_DB}\` LIKE '${tbl}';" | grep -qx "$tbl"; then
    fail "Expected Koha table '${KOHA_DB}.${tbl}' was not found. Aborting safely."
  fi
done
ok "Verified Koha DB '$KOHA_DB' and all 4 read-only tables exist."

# -----------------------------------------------------------------------------
# 4. Install ONLY missing PHP extensions / tools (never upgrades system PHP)
# -----------------------------------------------------------------------------
info "4/8 Checking required packages (missing only, no system upgrades)..."

MISSING_PKGS=()
for cmd_pkg in "git:git" "curl:curl" "openssl:openssl"; do
  cmd="${cmd_pkg%%:*}"
  pkg="${cmd_pkg##*:}"
  if ! command -v "$cmd" >/dev/null 2>&1; then
    MISSING_PKGS+=("$pkg")
  fi
done

if ! command -v php >/dev/null 2>&1; then
  MISSING_PKGS+=(php libapache2-mod-php php-mysql php-gd php-mbstring php-intl php-zip php-xml)
else
  PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
  ok "Using existing PHP $PHP_VER (will NOT change PHP version)"
  for ext_pkg in "mysqli:php-mysql" "gd:php-gd" "mbstring:php-mbstring" "intl:php-intl" "zip:php-zip" "xml:php-xml"; do
    ext="${ext_pkg%%:*}"
    pkg="${ext_pkg##*:}"
    if ! php -m 2>/dev/null | grep -iq "^${ext}$"; then
      MISSING_PKGS+=("$pkg")
    fi
  done
  if ! ls /etc/apache2/mods-enabled/php*.load >/dev/null 2>&1; then
    MISSING_PKGS+=("libapache2-mod-php")
  fi
fi

if [[ "${#MISSING_PKGS[@]}" -gt 0 ]]; then
  info "Installing missing packages: ${MISSING_PKGS[*]}"
  apt-get update -qq
  DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends "${MISSING_PKGS[@]}"
else
  ok "All required packages are already installed."
fi

# Enable mod_rewrite and mod_headers safely (needed for .htaccess security rules)
a2enmod rewrite >/dev/null 2>&1 || true
a2enmod headers >/dev/null 2>&1 || true

# -----------------------------------------------------------------------------
# 5. Deploy application files safely
# -----------------------------------------------------------------------------
info "5/8 Deploying In Out System to $INSTALL_DIR..."

PRESERVED_CONFIG=""
PRESERVED_BANNER=""

if [[ -d "$INSTALL_DIR" ]]; then
  TS="$(date +%Y%m%d_%H%M%S)"
  BACKUP_TAR="/tmp/inout_files_backup_${TS}.tar.gz"
  tar -czf "$BACKUP_TAR" -C "$(dirname "$INSTALL_DIR")" "$(basename "$INSTALL_DIR")" 2>/dev/null || true
  warn "Existing directory found. Backed up to $BACKUP_TAR"

  if [[ -f "$INSTALL_DIR/functions/dbconn.local.php" ]]; then
    PRESERVED_CONFIG="$(mktemp)"
    cp "$INSTALL_DIR/functions/dbconn.local.php" "$PRESERVED_CONFIG"
  fi
  if [[ -f "$INSTALL_DIR/assets/img/banner.png" ]]; then
    PRESERVED_BANNER="$(mktemp)"
    cp "$INSTALL_DIR/assets/img/banner.png" "$PRESERVED_BANNER"
  fi

  if [[ -d "$INSTALL_DIR/.git" ]]; then
    git -C "$INSTALL_DIR" pull --ff-only || warn "git pull skipped (local modifications present)."
  else
    warn "Existing directory is not a git repo; leaving files in place."
  fi
else
  git clone --depth 1 "$REPO_URL" "$INSTALL_DIR"
fi

if [[ -n "$PRESERVED_CONFIG" ]]; then
  cp "$PRESERVED_CONFIG" "$INSTALL_DIR/functions/dbconn.local.php"
  rm -f "$PRESERVED_CONFIG"
fi
if [[ -n "$PRESERVED_BANNER" ]]; then
  cp "$PRESERVED_BANNER" "$INSTALL_DIR/assets/img/banner.png"
  rm -f "$PRESERVED_BANNER"
fi
ok "Application files ready."

# -----------------------------------------------------------------------------
# 6. Provision dedicated least-privilege MySQL user & app database
# -----------------------------------------------------------------------------
info "6/8 Setting up '${APP_DB}' database & read-only Koha user '${APP_USER}'..."

"${MYSQL_ROOT_CMD[@]}" -e "CREATE DATABASE IF NOT EXISTS \`${APP_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

if "${MYSQL_ROOT_CMD[@]}" -NBe "SHOW TABLES FROM \`${APP_DB}\` LIKE 'inout';" | grep -qx 'inout'; then
  warn "Database '${APP_DB}' already contains tables. Skipping base schema import to preserve existing data."
else
  "${MYSQL_ROOT_CMD[@]}" "$APP_DB" < "$INSTALL_DIR/DB/inout.sql"
  if [[ -f "$INSTALL_DIR/DB/migrations/v7_upgrade.sql" ]]; then
    "${MYSQL_ROOT_CMD[@]}" "$APP_DB" < "$INSTALL_DIR/DB/migrations/v7_upgrade.sql"
  fi
  if [[ -f "$INSTALL_DIR/DB/migrations/v8_features.sql" ]]; then
    "${MYSQL_ROOT_CMD[@]}" "$APP_DB" < "$INSTALL_DIR/DB/migrations/v8_features.sql"
  fi

  DEFAULT_LOC="$(prompt_read "Enter your first library location name [Main Library]: " "Main Library")"
  ESCAPED_LOC="${DEFAULT_LOC//\'/\'\'}"
  "${MYSQL_ROOT_CMD[@]}" "$APP_DB" -e "INSERT INTO \`loc\` (\`loc\`) VALUES ('${ESCAPED_LOC}');"
  ok "Imported schema, migrations, and created location '${DEFAULT_LOC}'."
fi

# Generate strong random password only if creating/updating local config
if [[ ! -f "$INSTALL_DIR/functions/dbconn.local.php" ]]; then
  APP_PASS="$(openssl rand -base64 32 | tr -dc 'A-Za-z0-9' | head -c 24)"
  QR_SECRET="$(openssl rand -hex 32)"
  SYS_TZ="Asia/Kolkata"
  if [[ -f /etc/timezone ]]; then
    SYS_TZ="$(tr -d '[:space:]' < /etc/timezone)"
  fi

  "${MYSQL_ROOT_CMD[@]}" <<SQL
CREATE USER IF NOT EXISTS '${APP_USER}'@'localhost' IDENTIFIED BY '${APP_PASS}';
ALTER USER '${APP_USER}'@'localhost' IDENTIFIED BY '${APP_PASS}';
GRANT ALL PRIVILEGES ON \`${APP_DB}\`.* TO '${APP_USER}'@'localhost';
GRANT SELECT ON \`${KOHA_DB}\`.\`borrowers\`   TO '${APP_USER}'@'localhost';
GRANT SELECT ON \`${KOHA_DB}\`.\`patronimage\` TO '${APP_USER}'@'localhost';
GRANT SELECT ON \`${KOHA_DB}\`.\`categories\`  TO '${APP_USER}'@'localhost';
GRANT SELECT ON \`${KOHA_DB}\`.\`branches\`    TO '${APP_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

  cat > "$INSTALL_DIR/functions/dbconn.local.php" <<PHP
<?php
return [
    'servername' => '127.0.0.1',
    'username'   => '${APP_USER}',
    'password'   => '${APP_PASS}',
    'db'         => '${APP_DB}',
    'koha_db'    => '${KOHA_DB}',
    'timezone'   => '${SYS_TZ}',
    'qr_secret'  => '${QR_SECRET}',
];
PHP
  ok "Created least-privilege DB user '${APP_USER}' (SELECT-only on 4 Koha tables)."
else
  ok "Preserved existing functions/dbconn.local.php."
fi

# -----------------------------------------------------------------------------
# 7. Permissions & standalone Apache config (never edits Koha VirtualHosts)
# -----------------------------------------------------------------------------
info "7/8 Setting permissions and validating Apache configuration..."

find "$INSTALL_DIR" -type d -exec chmod 755 {} \;
find "$INSTALL_DIR" -type f -exec chmod 644 {} \;
chown -R www-data:www-data "$INSTALL_DIR"
chown root:www-data "$INSTALL_DIR/functions/dbconn.local.php"
chmod 640 "$INSTALL_DIR/functions/dbconn.local.php"

cat > "$APACHE_CONF" <<APACHE
# Managed by In Out Management System installer — safe to remove with uninstall.sh
Alias /inout ${INSTALL_DIR}

<Directory ${INSTALL_DIR}>
    Options -Indexes +FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
APACHE

a2enconf inout >/dev/null 2>&1 || true

if apache2ctl configtest >/dev/null 2>&1; then
  systemctl reload apache2
  ok "Apache configuration validated and reloaded gracefully."
else
  a2disconf inout >/dev/null 2>&1 || true
  rm -f "$APACHE_CONF"
  fail "Apache configtest failed! Removed inout.conf so Koha remains unaffected."
fi

# -----------------------------------------------------------------------------
# 8. Self-test & Summary
# -----------------------------------------------------------------------------
info "8/8 Running post-install self-test..."

HEALTH_OUT="$(curl -sS http://127.0.0.1/inout/api/health.php || true)"
if echo "$HEALTH_OUT" | grep -q '"ok":true'; then
  ok "Health check passed: $HEALTH_OUT"
else
  warn "Health check returned: ${HEALTH_OUT:-no response}"
fi

BLOCK_CODE="$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1/inout/DB/inout.sql || echo '000')"
if [[ "$BLOCK_CODE" == "403" ]]; then
  ok "Security rule check passed (DB/inout.sql -> HTTP 403)."
else
  warn "Expected HTTP 403 for DB/inout.sql, got HTTP $BLOCK_CODE."
fi

SERVER_IP="$(hostname -I 2>/dev/null | awk '{print $1}' || echo 'localhost')"

cat <<SUMMARY

========================================================================
  In Out Management System — Installation Complete!
========================================================================
  Open in your browser:
    http://${SERVER_IP}/inout/login.php

  Default Accounts (CHANGE THESE PASSWORDS after first login!):
    Master   : master  /  superuser   (Location: Master)
    Admin    : admin   /  library     (Location: your library)
    Operator : user    /  123456      (Location: your library)

  Koha Safety:
    - Koha DB '${KOHA_DB}' is accessed READ-ONLY (4 tables only).
    - No Koha files or VirtualHosts were modified.

  Install Log : ${LOG_FILE}
  Uninstall   : sudo bash ${INSTALL_DIR}/uninstall.sh
========================================================================

SUMMARY
