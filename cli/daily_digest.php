<?php
declare(strict_types=1);

/**
 * Daily Summary Digest CLI Script
 * Compiles today's visit totals, unique visitors, peak hour, and open sessions.
 * Optionally posts JSON summary to INOUT_DIGEST_WEBHOOK env var (Slack/Teams/etc.).
 *
 * Suggested cron (daily at 21:05):
 *   5 21 * * * /usr/bin/php /usr/share/koha/opac/htdocs/inout/cli/daily_digest.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('CLI access only.');
}

require_once __DIR__ . '/../functions/dbconn.php';

$today = date('Y-m-d');

$kpiStmt = $conn->prepare("
    SELECT
        COUNT(`sl`) AS total_visits,
        COUNT(DISTINCT `cardnumber`) AS unique_visitors,
        COALESCE(SUM(CASE WHEN `status` = 'IN' THEN 1 ELSE 0 END), 0) AS still_in,
        COALESCE(SUM(CASE WHEN `gender` = 'M' THEN 1 ELSE 0 END), 0) AS males,
        COALESCE(SUM(CASE WHEN `gender` = 'F' THEN 1 ELSE 0 END), 0) AS females
    FROM `inout`
    WHERE `date` = ?
");
$kpiStmt->bind_param('s', $today);
$kpiStmt->execute();
$kpi = $kpiStmt->get_result()->fetch_assoc() ?: [];

$peakStmt = $conn->prepare("
    SELECT HOUR(`entry`) AS hr, COUNT(`sl`) AS cnt
    FROM `inout`
    WHERE `date` = ?
    GROUP BY hr
    ORDER BY cnt DESC
    LIMIT 1
");
$peakStmt->bind_param('s', $today);
$peakStmt->execute();
$peak = $peakStmt->get_result()->fetch_assoc();
$peakLabel = $peak ? sprintf('%02d:00 (%d entries)', (int)$peak['hr'], (int)$peak['cnt']) : 'N/A';

$summaryText = sprintf(
    "InOut Daily Digest (%s)\n- Total Visits: %d\n- Unique Visitors: %d\n- Male / Female: %d / %d\n- Peak Hour: %s\n- Still Checked IN: %d\n",
    $today,
    (int)($kpi['total_visits'] ?? 0),
    (int)($kpi['unique_visitors'] ?? 0),
    (int)($kpi['males'] ?? 0),
    (int)($kpi['females'] ?? 0),
    $peakLabel,
    (int)($kpi['still_in'] ?? 0)
);

echo $summaryText;

$webhook = getenv('INOUT_DIGEST_WEBHOOK') ?: '';
if ($webhook !== '') {
    $payload = json_encode(['text' => $summaryText]);
    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\n",
            'content' => $payload,
            'timeout' => 5,
        ],
    ]);
    @file_get_contents($webhook, false, $ctx);
    echo "[INFO] Dispatched digest to webhook.\n";
}
