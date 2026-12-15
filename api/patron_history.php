<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$access = $_SESSION['user_access'] ?? [];
if (!in_array('U02', $access, true) && !in_array('U03', $access, true) && !in_array('R01', $access, true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

require_once __DIR__ . '/../functions/dbconn.php';

$card = strtoupper(trim($_GET['card'] ?? ''));
if ($card === '') {
    echo json_encode(['card' => '', 'rows' => []]);
    exit();
}

$stmt = $conn->prepare("
    SELECT `date`, `entry`, `exit`, `status`, `loc`,
           SUBTIME(IF(`status` = 'OUT', `exit`, CURTIME()), `entry`) AS duration
    FROM `inout`
    WHERE `cardnumber` = ?
    ORDER BY `sl` DESC
    LIMIT 10
");
$stmt->bind_param("s", $card);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($r = $res->fetch_assoc()) {
    $rows[] = $r;
}

echo json_encode(['card' => $card, 'rows' => $rows]);
