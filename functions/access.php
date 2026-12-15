<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Enforce inactivity timeout when configured (skip for unattended kiosk pages if $skip_timeout is set)
if (empty($skip_timeout)) {
    $timeout = isset($_SESSION['sessiontime']) ? (int)$_SESSION['sessiontime'] : 7200;
    if ($timeout > 0 && isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > $timeout) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php?msg=2');
        exit();
    }
}
$_SESSION['last_activity'] = time();

$user_access = $_SESSION['user_access'] ?? [];
if (!is_array($user_access)) {
    $user_access = [];
}

if (!empty($acc_code) && !in_array($acc_code, $user_access, true)) {
    header('Location: index.php');
    exit();
}
