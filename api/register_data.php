<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$access = $_SESSION['user_access'] ?? [];
if (!in_array('U03', $access, true) && !in_array('R01', $access, true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

require_once __DIR__ . '/../functions/dbconn.php';

$draw   = max(1, (int)($_GET['draw'] ?? 1));
$start  = max(0, (int)($_GET['start'] ?? 0));
$length = (int)($_GET['length'] ?? 25);
if ($length < 1 || $length > 500) {
    $length = 25;
}

$search = trim($_GET['search']['value'] ?? '');
$fdate  = trim($_GET['fdate'] ?? '');
$tdate  = trim($_GET['tdate'] ?? '');
$slib   = $_SESSION['loc'] ?? 'Master';

$orderColIdx = (int)($_GET['order'][0]['column'] ?? 0);
$orderDir    = strtoupper($_GET['order'][0]['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
$orderCols   = ['sl', 'cardnumber', 'name', 'email', 'mob', 'date', 'entry', 'exit'];
$orderCol    = $orderCols[$orderColIdx] ?? 'sl';

$where  = [];
$params = [];
$types  = '';

if ($slib !== 'Master') {
    $where[]  = '`loc` = ?';
    $params[] = $slib;
    $types   .= 's';
}

$hasDates = ($fdate !== '' && $tdate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fdate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tdate));
if ($hasDates) {
    $where[]  = '`date` BETWEEN ? AND ?';
    $params[] = $fdate;
    $params[] = $tdate;
    $types   .= 'ss';
}

$baseWhereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

// Total count (before search)
$totalStmt = $conn->prepare("SELECT COUNT(*) FROM `inout` $baseWhereSql");
if ($types !== '') {
    $totalStmt->bind_param($types, ...$params);
}
$totalStmt->execute();
$recordsTotal = (int)$totalStmt->get_result()->fetch_row()[0];

// Search filter
$filterWhere  = $where;
$filterParams = $params;
$filterTypes  = $types;

if ($search !== '') {
    $like = '%' . $search . '%';
    $filterWhere[]  = '(`cardnumber` LIKE ? OR `name` LIKE ? OR `email` LIKE ? OR `mob` LIKE ? OR `loc` LIKE ?)';
    array_push($filterParams, $like, $like, $like, $like, $like);
    $filterTypes .= 'sssss';
}

$filterWhereSql = empty($filterWhere) ? '' : 'WHERE ' . implode(' AND ', $filterWhere);

$filtStmt = $conn->prepare("SELECT COUNT(*) FROM `inout` $filterWhereSql");
if ($filterTypes !== '') {
    $filtStmt->bind_param($filterTypes, ...$filterParams);
}
$filtStmt->execute();
$recordsFiltered = (int)$filtStmt->get_result()->fetch_row()[0];

// Page data
$dataParams   = $filterParams;
$dataTypes    = $filterTypes . 'ii';
$dataParams[] = $start;
$dataParams[] = $length;

$dataStmt = $conn->prepare("
    SELECT `sl`, `cardnumber`, `name`, `email`, `mob`, `date`, `entry`, `exit`
    FROM `inout`
    $filterWhereSql
    ORDER BY `$orderCol` $orderDir
    LIMIT ?, ?
");
$dataStmt->bind_param($dataTypes, ...$dataParams);
$dataStmt->execute();
$res = $dataStmt->get_result();

$data = [];
while ($r = $res->fetch_assoc()) {
    $data[] = [
        (int)$r['sl'],
        $r['cardnumber'],
        $r['name'],
        $r['email'],
        $r['mob'],
        $r['date'],
        $r['entry'],
        $r['exit'],
    ];
}

echo json_encode([
    'draw'            => $draw,
    'recordsTotal'    => $recordsTotal,
    'recordsFiltered' => $recordsFiltered,
    'data'            => $data,
]);
