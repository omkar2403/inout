<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../functions/dbconn.php';

$appOk  = false;
$kohaOk = false;

try {
    $appOk  = $conn->ping();
    $kohaOk = $koha->ping();
} catch (Throwable $e) {
    $appOk = false;
}

http_response_code(($appOk && $kohaOk) ? 200 : 503);
echo json_encode([
    'ok'   => ($appOk && $kohaOk),
    'app'  => $appOk,
    'koha' => $kohaOk,
    'time' => date('c'),
]);
