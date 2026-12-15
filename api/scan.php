<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || empty($_SESSION['loc'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$userAccess = $_SESSION['user_access'] ?? [];
if (!in_array('U02', $userAccess, true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

require_once __DIR__ . '/../functions/dbconn.php';
require_once __DIR__ . '/../functions/general.php';
require_once __DIR__ . '/../process/operations/scan_service.php';

$rawInput = trim((string)($_POST['id'] ?? $_GET['id'] ?? ''));

// Optional HMAC-signed mobile QR token support: qr:<CARD>.<UNIX_EXP>.<HEX_HMAC_SHA256>
if (str_starts_with(strtolower($rawInput), 'qr:')) {
    $secret = getenv('INOUT_QR_SECRET') ?: ($dbConfig['qr_secret'] ?? '');
    if ($secret === '') {
        http_response_code(400);
        echo json_encode(['error' => 'QR signing secret not configured', 'msg' => '3']);
        exit();
    }
    $parts = explode('.', substr($rawInput, 3));
    if (count($parts) !== 3) {
        http_response_code(400);
        echo json_encode(['error' => 'Malformed QR token', 'msg' => '3']);
        exit();
    }
    [$qrCard, $qrExp, $qrSig] = $parts;
    if (!ctype_digit($qrExp) || (int)$qrExp < time()) {
        http_response_code(400);
        echo json_encode(['error' => 'QR token expired', 'msg' => '3']);
        exit();
    }
    $expected = hash_hmac('sha256', $qrCard . '.' . $qrExp, $secret);
    if (!hash_equals($expected, strtolower($qrSig))) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid QR signature', 'msg' => '3']);
        exit();
    }
    $rawInput = $qrCard;
}

$loc     = $_SESSION['loc'];
$locname = $_SESSION['locname'] ?? $loc;
$libtime = $_SESSION['libtime'] ?? '20:30:00';

$scan = process_barcode_scan($conn, $koha, $rawInput, $loc, $locname, $libtime);

// Include updated live stats
include __DIR__ . '/../process/operations/stats.php';

$response = [
    'usn'       => $scan['usn'],
    'name'      => $scan['e_name'],
    'status'    => $scan['d_status'],
    'msg'       => $scan['msg'],
    'date'      => $scan['date'],
    'time'      => $scan['time1'],
    'duration'  => $scan['otime'][0] ?? null,
    'warning'   => $scan['warning'],
    'image_b64' => $scan['e_img'] ? base64_encode($scan['e_img']) : null,
    'stats'     => [
        'male'   => $male[0],
        'female' => $female[0],
        'in'     => $tin[0],
        'visit'  => $visit[0],
    ],
];

echo json_encode($response);
exit();
