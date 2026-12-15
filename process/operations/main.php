<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$loc     = $_SESSION['loc'] ?? '';
$locname = $_SESSION['locname'] ?? $loc;
$libtime = $_SESSION['libtime'] ?? '20:30:00';

require_once __DIR__ . '/../../functions/dbconn.php';
require_once __DIR__ . '/../../functions/general.php';
require_once __DIR__ . '/scan_service.php';

$usn            = '';
$e_name         = null;
$d_status       = null;
$e_img          = null;
$msg            = null;
$date           = null;
$time           = date('H:i:s');
$time1          = '-';
$otime          = ['00:00:00'];
$patron_warning = null;

if (isset($_GET['id']) && trim($_GET['id']) !== '' && $loc !== '') {
    $scan           = process_barcode_scan($conn, $koha, $_GET['id'], $loc, $locname, $libtime);
    $usn            = $scan['usn'];
    $e_name         = $scan['e_name'];
    $d_status       = $scan['d_status'];
    $e_img          = $scan['e_img'];
    $msg            = $scan['msg'];
    $date           = $scan['date'];
    $time           = $scan['time'];
    $time1          = $scan['time1'];
    $otime          = $scan['otime'];
    $patron_warning = $scan['warning'];
}
