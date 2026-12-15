<?php
session_start();

if (!isset($_POST['submit'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/functions/csrf.php';

if (!csrf_verify()) {
    header('Location: login.php?msg=1');
    exit();
}

$name = trim($_POST['name'] ?? '');
$pass = trim($_POST['pass'] ?? '');
$loc  = trim($_POST['loc'] ?? '');

if ($name === '' || $pass === '' || $loc === '') {
    header('Location: login.php?msg=1');
    exit();
}

$ftime = strtotime('12:00:00');
$stime = strtotime('17:00:00');
$ltime = time();

if ($ftime > $ltime) {
    $shift = 'Morning';
} elseif ($stime > $ltime) {
    $shift = 'Noon';
} else {
    $shift = 'Evening';
}

// Fetch user by username
$stmt = $conn->prepare("SELECT * FROM `users` WHERE `username` = ? LIMIT 1");
$stmt->bind_param("s", $name);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: login.php?msg=1');
    exit();
}

$user = $result->fetch_assoc();

// Verify password: supports modern password_hash() and transparently upgrades legacy SHA-1 hashes
$storedHash = $user['pass'] ?? '';
$passwordValid = false;
$needsRehash = false;

if (password_verify($pass, $storedHash)) {
    $passwordValid = true;
    $needsRehash = password_needs_rehash($storedHash, PASSWORD_DEFAULT);
} elseif (strlen($storedHash) === 40 && ctype_xdigit($storedHash) && hash_equals(strtolower($storedHash), sha1($pass))) {
    $passwordValid = true;
    $needsRehash = true;
}

if (!$passwordValid) {
    logEvent($conn, 'Guest', $name, 'Failed Login Attempt');
    header('Location: login.php?msg=1');
    exit();
}

if ((int)$user['active'] !== 1) {
    header('Location: login.php?msg=3');
    exit();
}

// Upgrade legacy hash & update last login timestamp
$nowLabel = date('d/m/Y h:i A');
if ($needsRehash) {
    $newHash = password_hash($pass, PASSWORD_DEFAULT);
    $upd = $conn->prepare("UPDATE `users` SET `pass` = ?, `llogin` = ? WHERE `id` = ?");
    $upd->bind_param("ssi", $newHash, $nowLabel, $user['id']);
    $upd->execute();
} else {
    $upd = $conn->prepare("UPDATE `users` SET `llogin` = ? WHERE `id` = ?");
    $upd->bind_param("si", $nowLabel, $user['id']);
    $upd->execute();
}

// Fetch setup key-value pairs
$setup = [];
$setupRes = $conn->query("SELECT `var`, `value` FROM `setup`");
while ($row = $setupRes->fetch_row()) {
    $setup[$row[0]] = $row[1];
}

// Fetch role
$roleResult = getDataById($conn, 'roles', (int)$user['role']);
$role = $roleResult->fetch_assoc();
if (!$role) {
    header('Location: login.php?msg=1');
    exit();
}

// Regenerate session ID to prevent session fixation
session_regenerate_id(true);

$_SESSION['t']             = $shift;
$_SESSION['user_id']       = (int)$user['id'];
$_SESSION['user_role']     = $role['rname'];
$_SESSION['user_name']     = $user['fname'];
$_SESSION['user_access']   = array_values(array_filter(explode(';', $role['acc_code']), fn($c) => $c !== ''));
$_SESSION['sessiontime']   = isset($setup['sessiontime']) ? (int)$setup['sessiontime'] : 7200;
$_SESSION['last_activity'] = time();

if ($loc !== 'Master') {
    // Validate selected location exists
    $locStmt = $conn->prepare("SELECT `loc` FROM `loc` WHERE `loc` = ? LIMIT 1");
    $locStmt->bind_param("s", $loc);
    $locStmt->execute();
    if ($locStmt->get_result()->num_rows === 0) {
        header('Location: login.php?msg=1');
        exit();
    }

    if ($role['rname'] === 'Admin') {
        $_SESSION['id']      = $role['rname'];
        $_SESSION['loc']     = $loc;
        $_SESSION['locname'] = $loc;
        $_SESSION['lib']     = $setup['cname'] ?? 'Library';
        logEvent($conn, $role['rname'], $user['id'], 'Login (' . $loc . ')');
        header('Location: index.php?msg=' . urlencode($shift));
        exit();
    } elseif ($role['rname'] === 'User') {
        $_SESSION['id']         = $role['rname'];
        $_SESSION['loc']        = $loc;
        $_SESSION['locname']    = $loc;
        $_SESSION['lib']        = $setup['cname'] ?? 'Library';
        $_SESSION['libtime']    = $setup['libtime'] ?? '20:30:00';
        $_SESSION['noname']     = $setup['noname'] ?? 'USN';
        $_SESSION['banner']     = $setup['banner'] ?? 'false';
        $_SESSION['activedash'] = $setup['activedash'] ?? 'quote';
        logEvent($conn, $role['rname'], $user['id'], 'Kiosk Login (' . $loc . ')');
        header('Location: dash.php');
        exit();
    } else {
        header('Location: login.php?msg=1');
        exit();
    }
} else {
    if ($role['rname'] === 'Master') {
        $_SESSION['id']      = $role['rname'];
        $_SESSION['loc']     = 'Master';
        $_SESSION['locname'] = 'Master';
        $_SESSION['lib']     = $setup['cname'] ?? 'Master';
        logEvent($conn, $role['rname'], $user['id'], 'Master Login');
        header('Location: index.php?msg=' . urlencode($shift));
        exit();
    } else {
        header('Location: login.php?msg=1');
        exit();
    }
}
