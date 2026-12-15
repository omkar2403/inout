#!/usr/bin/env bash
# =============================================================================
# In Out Management System — Clean Uninstaller (NEVER touches Koha)
# =============================================================================
set -euo pipefail

APP_DB="inout"
APP_USER="inout_app"
INSTALL_DIR="/usr/share/koha/opac/htdocs/inout"
APACHE_CONF="/etc/apache2/conf-available/inout.conf"

[[ "$EUID" -eq 0 ]] || { echo "Please run with sudo: sudo bash uninstall.sh" >&2; exit 1; }

echo "This will remove the In Out Management System."
echo "Koha and its database will NOT be touched."
read -r -p "Continue? [y/N]: " confirm
[[ "$confirm" =~ ^[Yy]$ ]] || { echo "Cancelled."; exit 0; }

# 1. Remove standalone Apache config
if [[ -f "$APACHE_CONF" ]]; then
  a2disconf inout >/dev/null 2>&1 || true
  rm -f "$APACHE_CONF"
  if apache2ctl configtest >/dev/null 2>&1; then
    systemctl reload apache2
  fi
  echo "[OK] Removed Apache config ($APACHE_CONF)."
fi

# 2. Drop dedicated MySQL user (keeps inout DB data unless explicitly requested)
MYSQL_BIN="$(command -v mysql || command -v mariadb || true)"
if [[ -n "$MYSQL_BIN" ]]; then
  "$MYSQL_BIN" -e "DROP USER IF EXISTS '${APP_USER}'@'localhost'; FLUSH PRIVILEGES;" 2>/dev/null || true
  echo "[OK] Removed MySQL user '${APP_USER}'@'localhost'."

  read -r -p "Also DROP the '${APP_DB}' database (ALL gate logs will be deleted)? [y/N]: " drop_db
  if [[ "$drop_db" =~ ^[Yy]$ ]]; then
    "$MYSQL_BIN" -e "DROP DATABASE IF EXISTS \`${APP_DB}\`;" 2>/dev/null || true
    echo "[OK] Dropped database '${APP_DB}'."
  else
    echo "[OK] Kept database '${APP_DB}' intact."
  fi
fi

# 3. Remove application directory
if [[ -d "$INSTALL_DIR" ]]; then
  read -r -p "Remove folder '${INSTALL_DIR}'? [y/N]: " rm_dir
  if [[ "$rm_dir" =~ ^[Yy]$ ]]; then
    rm -rf "$INSTALL_DIR"
    echo "[OK] Removed '${INSTALL_DIR}'."
  else
    echo "[OK] Kept '${INSTALL_DIR}'."
  fi
fi

echo "Uninstall complete. Koha remains untouched."
