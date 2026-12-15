<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$dbConfig = [
    'servername' => getenv('INOUT_DB_HOST') ?: 'localhost',
    'username'   => getenv('INOUT_DB_USER') ?: 'root',
    'password'   => getenv('INOUT_DB_PASS') !== false ? getenv('INOUT_DB_PASS') : 'root',
    'db'         => getenv('INOUT_DB_NAME') ?: 'inout',
    'koha_db'    => getenv('INOUT_KOHA_DB') ?: 'koha_library',
    'timezone'   => getenv('INOUT_TIMEZONE') ?: 'Asia/Kolkata',
];

$localConfigFile = __DIR__ . '/dbconn.local.php';
if (is_file($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (is_array($localConfig)) {
        $dbConfig = array_merge($dbConfig, $localConfig);
    }
}

$servername = $dbConfig['servername'];
$username   = $dbConfig['username'];
$password   = $dbConfig['password'];
$db         = $dbConfig['db'];
$koha_db    = $dbConfig['koha_db'];

date_default_timezone_set($dbConfig['timezone']);

try {
    $conn = new mysqli($servername, $username, $password, $db);
    $koha = new mysqli($servername, $username, $password, $koha_db);
    $conn->set_charset("utf8mb4");
    $koha->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    die("Database connection failed. Please check server configuration.");
}

function sanitize(mysqli $conn, string|null $str): string {
    return $str !== null ? $conn->real_escape_string($str) : '';
}
