<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die('Unauthorized');
}

$access = $_SESSION['user_access'] ?? [];
if (!in_array('U03', $access, true) && !in_array('R01', $access, true)) {
    http_response_code(403);
    die('Forbidden');
}

require_once __DIR__ . '/../functions/dbconn.php';

$fdate = trim($_GET['fdate'] ?? '');
$tdate = trim($_GET['tdate'] ?? '');
$slib  = $_SESSION['loc'] ?? 'Master';

$where  = [];
$params = [];
$types  = '';

if ($slib !== 'Master') {
    $where[]  = '`loc` = ?';
    $params[] = $slib;
    $types   .= 's';
}

if ($fdate !== '' && $tdate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fdate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tdate)) {
    $where[]  = '`date` BETWEEN ? AND ?';
    $params[] = $fdate;
    $params[] = $tdate;
    $types   .= 'ss';
}

$whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
$filename = 'inout_export_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fputcsv($out, ['Sl', 'Card Number', 'Name', 'Gender', 'Date', 'Entry', 'Exit', 'Status', 'Location', 'Category', 'Branch', 'Email', 'Mobile']);

$stmt = $conn->prepare("
    SELECT `sl`, `cardnumber`, `name`, `gender`, `date`, `entry`, `exit`, `status`, `loc`, `cc`, `branch`, `email`, `mob`
    FROM `inout`
    $whereSql
    ORDER BY `sl` DESC
");
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_row()) {
    fputcsv($out, $row);
}

fclose($out);
exit();
