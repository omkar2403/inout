<?php
declare(strict_types=1);

/**
 * Privacy / PII Data Retention CLI Script
 * Clears email and mobile numbers from entries older than N days while preserving
 * aggregate visit counts for historical analytics.
 *
 * Usage:
 *   php cli/anonymize_pii.php --days=365 [--dry-run]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('CLI access only.');
}

require_once __DIR__ . '/../functions/dbconn.php';
require_once __DIR__ . '/../functions/dbfunc.php';

$options = getopt('', ['days::', 'dry-run']);
$days    = isset($options['days']) ? max(30, (int)$options['days']) : 365;
$dryRun  = array_key_exists('dry-run', $options);
$cutoff  = date('Y-m-d', strtotime("-{$days} days"));

$cntStmt = $conn->prepare("SELECT COUNT(*) FROM `inout` WHERE `date` < ? AND (`email` <> '' OR `mob` <> '')");
$cntStmt->bind_param('s', $cutoff);
$cntStmt->execute();
$eligible = (int)$cntStmt->get_result()->fetch_row()[0];

if ($dryRun) {
    echo "[DRY-RUN] Cutoff: {$cutoff} ({$days} days). Eligible rows: {$eligible}\n";
    exit(0);
}

$upd = $conn->prepare("UPDATE `inout` SET `email` = '', `mob` = '' WHERE `date` < ? AND (`email` <> '' OR `mob` <> '')");
$upd->bind_param('s', $cutoff);
$upd->execute();
$affected = $upd->affected_rows;

logEvent($conn, 'System', 0, "PII Anonymized {$affected} row(s) older than {$cutoff}");
echo "[" . date('Y-m-d H:i:s') . "] Anonymized {$affected} row(s) older than {$cutoff}.\n";
