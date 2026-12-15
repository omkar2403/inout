<?php
/**
 * CLI Auto-Checkout Script
 * Closes stale IN sessions from previous days or past library closing time.
 *
 * Suggested cron (run daily at 21:00):
 *   0 21 * * * /usr/bin/php /usr/share/koha/opac/htdocs/inout/cli/auto_checkout.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('CLI access only.');
}

require_once __DIR__ . '/../functions/dbconn.php';
require_once __DIR__ . '/../functions/dbfunc.php';
require_once __DIR__ . '/../functions/general.php';

$settings = setupStats($conn);
$libtime  = $settings[1] ?: '20:30:00';
$today    = date('Y-m-d');
$nowTime  = date('H:i:s');

$stmt = $conn->prepare("
    UPDATE `inout`
    SET `exit` = ?, `status` = 'OUT'
    WHERE `status` = 'IN'
      AND (`date` < ? OR (`date` = ? AND ? >= ?))
");
$stmt->bind_param("sssss", $libtime, $today, $today, $nowTime, $libtime);
$stmt->execute();
$closed = $stmt->affected_rows;

logEvent($conn, 'System', 0, "CLI Auto-Checkout closed {$closed} session(s)");
echo "[" . date('Y-m-d H:i:s') . "] Auto-checkout completed. Closed {$closed} session(s).\n";
