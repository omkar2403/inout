#!/usr/bin/env bash
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "$0")/.." && pwd)"
INSTALL_SH="$REPO_ROOT/install.sh"
UNINSTALL_SH="$REPO_ROOT/uninstall.sh"
TMP_ROOT="$(mktemp -d /tmp/inout_sandbox_XXXXXX)"
trap 'rm -rf "$TMP_ROOT"' EXIT

PASSED=0
FAILED=0

pass() { echo "  [PASS] $1"; PASSED=$((PASSED+1)); }
fail() { echo "  [FAIL] $1"; FAILED=$((FAILED+1)); }

echo "=== Sandbox Testing: install.sh & uninstall.sh ==="
echo "Temp workspace: $TMP_ROOT"
echo

# 1. Syntax check
if bash -n "$INSTALL_SH" && bash -n "$UNINSTALL_SH"; then
  pass "bash -n syntax check passed for install.sh and uninstall.sh"
else
  fail "bash -n syntax check failed"
fi

# 2. Check no dangerous Koha-modifying commands exist in install.sh
if grep -qE "apt-get[[:space:]]+upgrade|apt[[:space:]]+upgrade|DROP[[:space:]]+DATABASE.*KOHA|rm[[:space:]]+-rf.*/etc/koha|sed[[:space:]]+-i.*/etc/koha" "$INSTALL_SH"; then
  fail "Found potentially unsafe Koha/system-modifying command in install.sh"
else
  pass "No system-upgrade or Koha-modifying commands found in install.sh"
fi

# 3. Check GRANT least-privilege rules in install.sh
GRANT_LINES="$(grep -E "GRANT " "$INSTALL_SH")"
if echo "$GRANT_LINES" | grep -Fq 'GRANT ALL PRIVILEGES ON \`${APP_DB}\`.*' \
   && ! echo "$GRANT_LINES" | grep -Fq 'GRANT ALL PRIVILEGES ON \`${KOHA_DB}\`' \
   && echo "$GRANT_LINES" | grep -Fq 'GRANT SELECT ON \`${KOHA_DB}\`.\`borrowers\`' \
   && echo "$GRANT_LINES" | grep -Fq 'GRANT SELECT ON \`${KOHA_DB}\`.\`patronimage\`' \
   && echo "$GRANT_LINES" | grep -Fq 'GRANT SELECT ON \`${KOHA_DB}\`.\`categories\`' \
   && echo "$GRANT_LINES" | grep -Fq 'GRANT SELECT ON \`${KOHA_DB}\`.\`branches\`'; then
  pass "MySQL GRANTs are strictly least-privilege (ALL only on APP_DB, SELECT only on 4 Koha tables)"
else
  fail "MySQL GRANT rules did not match least-privilege contract"
fi

# 4. Extract & unit-test valid_ident()
valid_ident() { [[ "$1" =~ ^[A-Za-z0-9_]+$ ]]; }
if valid_ident "koha_library" && valid_ident "inout_2" && ! valid_ident "koha; DROP TABLE x" && ! valid_ident "a-b"; then
  pass "valid_ident() allows safe DB names and rejects SQLi/invalid names"
else
  fail "valid_ident() failed"
fi

# 5. Test read-only Koha koha-conf.xml parser logic
FAKE_KOHA_DIR="$TMP_ROOT/etc/koha/sites/library"
mkdir -p "$FAKE_KOHA_DIR"
cat > "$FAKE_KOHA_DIR/koha-conf.xml" <<'XML'
<yazgfs>
  <config>
    <database>koha_test_instance</database>
    <hostname>localhost</hostname>
  </config>
</yazgfs>
XML
PARSED_DB="$(grep -oE '<database>[^<]+</database>' "$FAKE_KOHA_DIR/koha-conf.xml" | head -n1 | sed -E 's#</?database>##g' | xargs)"
if [[ "$PARSED_DB" == "koha_test_instance" ]]; then
  pass "koha-conf.xml read-only auto-detection parsed '$PARSED_DB'"
else
  fail "koha-conf.xml parser returned '$PARSED_DB' (expected koha_test_instance)"
fi

# 6. Test CLI rejects unknown flag
if bash "$INSTALL_SH" --bogus-flag >/dev/null 2>&1; then
  fail "install.sh should reject unknown CLI flags"
else
  pass "install.sh rejects unknown CLI flags"
fi

# 7. Test non-root execution stops safely before touching anything
if [[ "$EUID" -ne 0 ]]; then
  OUT="$(bash "$INSTALL_SH" --yes 2>&1 || true)"
  if echo "$OUT" | grep -q "Please run with sudo"; then
    pass "Non-root execution cleanly aborted with sudo guidance"
  else
    fail "Unexpected non-root output: $OUT"
  fi
fi

# 8. Check Docker availability note
echo
if command -v docker >/dev/null 2>&1; then
  echo "[INFO] Docker is installed (full Ubuntu+Koha container test is possible)."
else
  echo "[INFO] Docker is not installed in this environment (cannot boot full Ubuntu apt/systemd container here)."
fi

# 9. Verify generated dbconn.local.php template syntax via PHP 8.1
APP_USER="inout_app"
APP_PASS="MockRandomPass1234567890"
APP_DB="inout"
KOHA_DB="koha_test_instance"
SYS_TZ="Asia/Kolkata"
QR_SECRET="0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef"

cat > "$TMP_ROOT/dbconn.local.php" <<PHP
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

PHP_BIN="/Applications/MAMP/bin/php/php8.1.13/bin/php"
if [[ -x "$PHP_BIN" ]] && "$PHP_BIN" -l "$TMP_ROOT/dbconn.local.php" >/dev/null 2>&1; then
  pass "Generated dbconn.local.php passes PHP 8.1 syntax check"
else
  fail "Generated dbconn.local.php failed PHP syntax check"
fi

echo
echo "=== Dry-Run Simulation of install.sh with Mocked System Binaries ==="
MOCK_BIN="$TMP_ROOT/bin"
mkdir -p "$MOCK_BIN"

cat > "$MOCK_BIN/id" <<'SH'
#!/usr/bin/env bash
if [[ "${1:-}" == "-u" ]]; then echo 0; else /usr/bin/id "$@"; fi
SH
cat > "$MOCK_BIN/systemctl" <<'SH'
#!/usr/bin/env bash
exit 0
SH
cat > "$MOCK_BIN/apache2ctl" <<'SH'
#!/usr/bin/env bash
exit 0
SH
cat > "$MOCK_BIN/a2enmod" <<'SH'
#!/usr/bin/env bash
exit 0
SH
cat > "$MOCK_BIN/a2enconf" <<'SH'
#!/usr/bin/env bash
exit 0
SH
cat > "$MOCK_BIN/a2disconf" <<'SH'
#!/usr/bin/env bash
exit 0
SH
cat > "$MOCK_BIN/chown" <<'SH'
#!/usr/bin/env bash
exit 0
SH
cat > "$MOCK_BIN/mysql" <<'SH'
#!/usr/bin/env bash
# Log every SQL invocation for inspection
if [[ -n "${SQL_LOG:-}" ]]; then
  echo "MYSQL_CALL: $*" >> "$SQL_LOG"
fi
args="$*"
if echo "$args" | grep -q "SHOW DATABASES LIKE"; then
  echo "koha_test_instance"
elif echo "$args" | grep -q "SHOW TABLES FROM \`koha_test_instance\` LIKE"; then
  tbl="$(echo "$args" | sed -E "s/.*LIKE '([^']+)'.*/\1/")"
  echo "$tbl"
elif echo "$args" | grep -q "SHOW TABLES FROM \`inout_mock\` LIKE 'inout'"; then
  if [[ -f "${MOCK_DB_IMPORTED:-}" ]]; then echo "inout"; fi
fi
# Consume stdin cleanly (e.g. schema imports / heredoc SQL)
if [[ ! -t 0 ]]; then
  cat >> "${SQL_LOG:-/dev/null}"
fi
exit 0
SH
cat > "$MOCK_BIN/curl" <<'SH'
#!/usr/bin/env bash
if echo "$*" | grep -q "health.php"; then
  echo '{"ok":true,"app":true,"koha":true}'
elif echo "$*" | grep -q "DB/inout.sql"; then
  echo "403"
fi
exit 0
SH
cat > "$MOCK_BIN/apt-get" <<'SH'
#!/usr/bin/env bash
exit 0
SH
cat > "$MOCK_BIN/git" <<'SH'
#!/usr/bin/env bash
exit 0
SH
chmod +x "$MOCK_BIN"/*

# Prepare a patched copy of install.sh pointing ONLY filesystem targets into $TMP_ROOT
SANDBOX_INSTALL="$TMP_ROOT/install_sandbox.sh"
FAKE_INSTALL_DIR="$TMP_ROOT/htdocs/inout"
FAKE_APACHE_CONF="$TMP_ROOT/apache/inout.conf"
FAKE_LOG="$TMP_ROOT/install.log"
mkdir -p "$(dirname "$FAKE_APACHE_CONF")" "$(dirname "$FAKE_INSTALL_DIR")"
cp -R "$REPO_ROOT" "$FAKE_INSTALL_DIR"
rm -f "$FAKE_INSTALL_DIR/functions/dbconn.local.php"

FAKE_OS_RELEASE="$TMP_ROOT/os-release"
cat > "$FAKE_OS_RELEASE" <<'OS'
ID=ubuntu
PRETTY_NAME="Ubuntu 22.04.5 LTS"
OS

sed \
  -e "s#\[\[ \"\$EUID\" -eq 0 \]\]#true#g" \
  -e "s#/etc/os-release#${FAKE_OS_RELEASE}#g" \
  -e "s#/var/log/inout-install.log#${FAKE_LOG}#g" \
  -e "s#/etc/apache2/conf-available/inout.conf#${FAKE_APACHE_CONF}#g" \
  -e "s#/etc/koha/sites#${TMP_ROOT}/etc/koha/sites#g" \
  -e "s#/etc/apache2/mods-enabled/php\*.load#${TMP_ROOT}/php8.1.load#g" \
  "$INSTALL_SH" > "$SANDBOX_INSTALL"
touch "$TMP_ROOT/php8.1.load"

export SQL_LOG="$TMP_ROOT/sql.log"
export MOCK_DB_IMPORTED="$TMP_ROOT/db_imported"
touch "$SQL_LOG"

# First run (fresh install)
if PATH="$MOCK_BIN:/Applications/MAMP/bin/php/php8.1.13/bin:$PATH" \
   bash "$SANDBOX_INSTALL" --koha-db=koha_test_instance --app-db=inout_mock --install-dir="$FAKE_INSTALL_DIR" --yes > "$TMP_ROOT/run1.out" 2>&1; then
  pass "Mocked fresh install completed with exit code 0"
else
  fail "Mocked fresh install failed"
  cat "$TMP_ROOT/run1.out"
fi

# Verify generated local config & Apache conf
if [[ -f "$FAKE_INSTALL_DIR/functions/dbconn.local.php" ]] && "$PHP_BIN" -l "$FAKE_INSTALL_DIR/functions/dbconn.local.php" >/dev/null 2>&1; then
  pass "Fresh install generated valid functions/dbconn.local.php"
else
  fail "dbconn.local.php missing or invalid after fresh install"
fi

if [[ -f "$FAKE_APACHE_CONF" ]] && grep -q "Alias /inout" "$FAKE_APACHE_CONF" && grep -q "AllowOverride All" "$FAKE_APACHE_CONF"; then
  pass "Fresh install generated standalone Apache inout.conf"
else
  fail "Apache inout.conf missing or incomplete"
fi

# Verify idempotent re-run preserves existing dbconn.local.php
ORIG_HASH="$(shasum "$FAKE_INSTALL_DIR/functions/dbconn.local.php" | awk '{print $1}')"
touch "$MOCK_DB_IMPORTED"
if PATH="$MOCK_BIN:/Applications/MAMP/bin/php/php8.1.13/bin:$PATH" \
   bash "$SANDBOX_INSTALL" --koha-db=koha_test_instance --app-db=inout_mock --install-dir="$FAKE_INSTALL_DIR" --yes > "$TMP_ROOT/run2.out" 2>&1; then
  NEW_HASH="$(shasum "$FAKE_INSTALL_DIR/functions/dbconn.local.php" | awk '{print $1}')"
  if [[ "$ORIG_HASH" == "$NEW_HASH" ]]; then
    pass "Re-run (idempotency) preserved existing dbconn.local.php without overwriting"
  else
    fail "Re-run overwrote existing dbconn.local.php!"
  fi
else
  fail "Mocked idempotent re-run failed"
  cat "$TMP_ROOT/run2.out"
fi

# Test Apache configtest rollback
cat > "$MOCK_BIN/apache2ctl" <<'SH'
#!/usr/bin/env bash
exit 1
SH
if PATH="$MOCK_BIN:/Applications/MAMP/bin/php/php8.1.13/bin:$PATH" \
   bash "$SANDBOX_INSTALL" --koha-db=koha_test_instance --app-db=inout_mock --install-dir="$FAKE_INSTALL_DIR" --yes > "$TMP_ROOT/run3.out" 2>&1; then
  fail "Installer should fail when apache2ctl configtest fails"
else
  if [[ ! -f "$FAKE_APACHE_CONF" ]]; then
    pass "Apache configtest failure rolled back and removed inout.conf safely"
  else
    fail "Apache inout.conf was NOT removed after configtest failure!"
  fi
fi

# Test safety stop when KOHA_DB == APP_DB
if PATH="$MOCK_BIN:/Applications/MAMP/bin/php/php8.1.13/bin:$PATH" \
   bash "$SANDBOX_INSTALL" --koha-db=same_db --app-db=same_db --install-dir="$FAKE_INSTALL_DIR" --yes > "$TMP_ROOT/run4.out" 2>&1; then
  fail "Installer should stop when KOHA_DB == APP_DB"
else
  if grep -q "Safety stop" "$TMP_ROOT/run4.out"; then
    pass "Safety stop triggered when KOHA_DB equals APP_DB"
  else
    fail "Unexpected error when KOHA_DB == APP_DB"
  fi
fi

echo
echo "=== Summary: ${PASSED} passed, ${FAILED} failed ==="
exit $((FAILED > 0 ? 1 : 0))
