<?php
session_start();

require_once __DIR__ . '/../../functions/dbconn.php';
require_once __DIR__ . '/../../functions/dbfunc.php';
require_once __DIR__ . '/../../functions/general.php';
require_once __DIR__ . '/../../functions/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$userAccess = $_SESSION['user_access'] ?? [];
$actorId    = $_SESSION['user_id'];
$actorRole  = $_SESSION['user_role'] ?? 'Unknown';

// Self-service password change (any logged-in user)
if (isset($_POST['changePassword'])) {
    require_csrf();
    $currentPass = $_POST['current_password'] ?? '';
    $newPass     = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if ($newPass === '' || strlen($newPass) < 6 || $newPass !== $confirmPass) {
        header('Location: ../../profile.php?msg=2');
        exit();
    }

    $stmt = $conn->prepare("SELECT `pass` FROM `users` WHERE `id` = ? LIMIT 1");
    $stmt->bind_param("i", $actorId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    $valid = false;
    if ($row) {
        $stored = $row['pass'];
        if (password_verify($currentPass, $stored)) {
            $valid = true;
        } elseif (strlen($stored) === 40 && ctype_xdigit($stored) && hash_equals(strtolower($stored), sha1($currentPass))) {
            $valid = true;
        }
    }

    if (!$valid) {
        header('Location: ../../profile.php?msg=3');
        exit();
    }

    $newHash = password_hash($newPass, PASSWORD_DEFAULT);
    $upd = $conn->prepare("UPDATE `users` SET `pass` = ? WHERE `id` = ?");
    $upd->bind_param("si", $newHash, $actorId);
    $upd->execute();

    logEvent($conn, $actorRole, $actorId, 'Password Changed');
    header('Location: ../../profile.php?msg=1');
    exit();
}

// All remaining actions require User Management permission (A02)
if (!in_array('A02', $userAccess, true)) {
    http_response_code(403);
    header('Location: ../../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../user_mgnt.php');
    exit();
}

require_csrf();

if (isset($_POST['addRole'])) {
    if (empty($_POST['code']) || !is_array($_POST['code'])) {
        header('Location: ../../user_mgnt.php?msg=1');
        exit();
    }

    $allowedCodes = ['INDEX', 'S01', 'A02', 'R01', 'N01', 'U02', 'U03'];
    $codes = ['INDEX'];
    foreach ($_POST['code'] as $code) {
        if (in_array($code, $allowedCodes, true) && !in_array($code, $codes, true)) {
            $codes[] = $code;
        }
    }
    $accCode = implode(';', $codes) . ';';
    $rname   = trim($_POST['role'] ?? '');
    $rdesc   = trim($_POST['r_desc'] ?? '');
    $id      = getsl($conn, 'id', 'roles');

    try {
        $stmt = $conn->prepare("INSERT INTO `roles` (`id`, `rname`, `rdesc`, `acc_code`) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $id, $rname, $rdesc, $accCode);
        $stmt->execute();
        logEvent($conn, $actorRole, $actorId, "Role Added: $rname");
        header('Location: ../../user_mgnt.php?msg=2');
        exit();
    } catch (mysqli_sql_exception $ex) {
        if ($ex->getCode() === 1062) {
            header('Location: ../../user_mgnt.php?msg=9');
            exit();
        }
        error_log($ex->getMessage());
        die("Database error while adding role.");
    }
}

if (isset($_POST['delrole'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 3) {
        header('Location: ../../user_mgnt.php?msg=3');
        exit();
    }
    $stmt = $conn->prepare("DELETE FROM `roles` WHERE `id` = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    logEvent($conn, $actorRole, $actorId, "Role Deleted: #$id");
    header('Location: ../../user_mgnt.php?msg=3');
    exit();
}

if (isset($_POST['editRole'])) {
    $id = (int)($_POST['id'] ?? 0);
    if (empty($_POST['code']) || !is_array($_POST['code'])) {
        header("Location: ../../edit_role.php?editrole=$id&msg=1");
        exit();
    }

    $allowedCodes = ['INDEX', 'S01', 'A02', 'R01', 'N01', 'U02', 'U03'];
    $codes = ['INDEX'];
    foreach ($_POST['code'] as $code) {
        if (in_array($code, $allowedCodes, true) && !in_array($code, $codes, true)) {
            $codes[] = $code;
        }
    }
    $accCode = implode(';', $codes) . ';';
    $rname   = trim($_POST['role'] ?? '');
    $rdesc   = trim($_POST['r_desc'] ?? '');

    $stmt = $conn->prepare("UPDATE `roles` SET `rname` = ?, `rdesc` = ?, `acc_code` = ? WHERE `id` = ?");
    $stmt->bind_param("sssi", $rname, $rdesc, $accCode, $id);
    $stmt->execute();
    logEvent($conn, $actorRole, $actorId, "Role Updated: $rname (#$id)");
    header('Location: ../../user_mgnt.php?msg=4');
    exit();
}

if (isset($_POST['addUser'])) {
    $id       = getsl($conn, 'id', 'users');
    $username = trim($_POST['username'] ?? '');
    $fname    = trim($_POST['fname'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = (int)($_POST['role'] ?? 0);
    $date     = date('d/m/Y h:i A');
    $passHash = password_hash($password, PASSWORD_DEFAULT);
    $active   = 1;

    try {
        $stmt = $conn->prepare("INSERT INTO `users` (`id`, `username`, `fname`, `pass`, `role`, `active`, `llogin`) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssiis", $id, $username, $fname, $passHash, $role, $active, $date);
        $stmt->execute();
        logEvent($conn, $actorRole, $actorId, "User Added: $username");
        header('Location: ../../user_mgnt.php?msg=5');
        exit();
    } catch (mysqli_sql_exception $ex) {
        if ($ex->getCode() === 1062) {
            header('Location: ../../user_mgnt.php?msg=8');
            exit();
        }
        error_log($ex->getMessage());
        die("Database error while adding user.");
    }
}

if (isset($_POST['editUser'])) {
    $id       = (int)($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $fname    = trim($_POST['fname'] ?? '');
    $role     = (int)($_POST['role'] ?? 0);
    $active   = (int)($_POST['active'] ?? 0) === 1 ? 1 : 0;
    $newPass  = $_POST['pass'] ?? '';

    if ($newPass === '') {
        $stmt = $conn->prepare("UPDATE `users` SET `username` = ?, `fname` = ?, `role` = ?, `active` = ? WHERE `id` = ?");
        $stmt->bind_param("ssiii", $username, $fname, $role, $active, $id);
    } else {
        $passHash = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE `users` SET `username` = ?, `fname` = ?, `pass` = ?, `role` = ?, `active` = ? WHERE `id` = ?");
        $stmt->bind_param("sssiii", $username, $fname, $passHash, $role, $active, $id);
    }
    $stmt->execute();
    logEvent($conn, $actorRole, $actorId, "User Updated: $username (#$id)");
    header('Location: ../../user_mgnt.php?msg=6');
    exit();
}

if (isset($_POST['deluser'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 3) {
        header('Location: ../../user_mgnt.php?msg=7');
        exit();
    }
    $stmt = $conn->prepare("DELETE FROM `users` WHERE `id` = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    logEvent($conn, $actorRole, $actorId, "User Deleted: #$id");
    header('Location: ../../user_mgnt.php?msg=7');
    exit();
}

header('Location: ../../user_mgnt.php');
exit();
