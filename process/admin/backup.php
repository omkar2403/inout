<?php
session_start();

require_once __DIR__ . '/../../functions/dbconn.php';
require_once __DIR__ . '/../../functions/dbfunc.php';
require_once __DIR__ . '/../../functions/general.php';
require_once __DIR__ . '/../../functions/access.php';

// Restrict database backup downloads to users with R01 permission
$userAccess = $_SESSION['user_access'] ?? [];
if (!in_array('R01', $userAccess, true)) {
    header('Location: ../../index.php');
    exit();
}

$userid   = $_SESSION['user_id'] ?? 0;
$usertype = $_SESSION['user_role'] ?? 'Guest';
$date     = date('Y-m-d');
$timeSlug = date('His');

$conn->set_charset('utf8mb4');

// Get all table names from the database
$tables = [];
$result = $conn->query('SHOW TABLES');
while ($row = $result->fetch_row()) {
    $tables[] = $row[0];
}

$sqlScript = "-- In Out Management System Database Backup\n";
$sqlScript .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
$sqlScript .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

foreach ($tables as $table) {
    $escapedTable = str_replace('`', '``', $table);
    $resCreate = $conn->query("SHOW CREATE TABLE `$escapedTable`");
    $rowCreate = $resCreate->fetch_row();

    $sqlScript .= "DROP TABLE IF EXISTS `$escapedTable`;\n";
    $sqlScript .= $rowCreate[1] . ";\n\n";

    $resData = $conn->query("SELECT * FROM `$escapedTable`");
    $columnCount = $resData->field_count;

    while ($row = $resData->fetch_row()) {
        $sqlScript .= "INSERT INTO `$escapedTable` VALUES(";
        $values = [];
        for ($j = 0; $j < $columnCount; $j++) {
            if ($row[$j] !== null) {
                $values[] = "'" . $conn->real_escape_string($row[$j]) . "'";
            } else {
                $values[] = 'NULL';
            }
        }
        $sqlScript .= implode(',', $values) . ");\n";
    }
    $sqlScript .= "\n";
}

$sqlScript .= "SET FOREIGN_KEY_CHECKS=1;\n";

// Log backup BEFORE sending headers/exiting
logEvent($conn, $usertype, $userid, 'Database Backup Done');

$backupFileName = "inout_v6_backup_{$date}_{$timeSlug}.sql";

header('Content-Description: File Transfer');
header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $backupFileName . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . strlen($sqlScript));

echo $sqlScript;
exit();
