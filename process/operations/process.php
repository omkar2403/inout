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
$edate      = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../index.php');
    exit();
}

require_csrf();

// Helper to upsert a setup key/value without relying on PRIMARY KEY
function upsertSetup(mysqli $conn, string $var, string $value): void {
    $chk = $conn->prepare("SELECT COUNT(*) FROM `setup` WHERE `var` = ?");
    $chk->bind_param("s", $var);
    $chk->execute();
    $count = (int)$chk->get_result()->fetch_row()[0];
    if ($count > 0) {
        $stmt = $conn->prepare("UPDATE `setup` SET `value` = ? WHERE `var` = ?");
        $stmt->bind_param("ss", $value, $var);
    } else {
        $stmt = $conn->prepare("INSERT INTO `setup` (`var`, `value`) VALUES (?, ?)");
        $stmt->bind_param("ss", $var, $value);
    }
    $stmt->execute();
}

// Setup actions (require S01)
if (isset($_POST['updateDash']) || isset($_POST['basic']) || isset($_POST['location']) || isset($_POST['updateCapacity']) || isset($_POST['uploadBanner'])) {
    if (!in_array('S01', $userAccess, true)) {
        http_response_code(403);
        header('Location: ../../index.php');
        exit();
    }
}

if (isset($_POST['updateDash'])) {
    $allowedDash = ['clock', 'newarrivals', 'quote'];
    $activedash = in_array($_POST['activedash'] ?? '', $allowedDash, true) ? $_POST['activedash'] : 'quote';
    upsertSetup($conn, 'activedash', $activedash);

    $banner = (($_POST['banner'] ?? 'name') === 'banner') ? 'true' : 'false';
    upsertSetup($conn, 'banner', $banner);

    logEvent($conn, $actorRole, $actorId, "Updated Main Screen Mode: $activedash");
    header('Location: ../../setup.php?msg=1');
    exit();
}

if (isset($_POST['basic'])) {
    $cname   = trim($_POST['cname'] ?? '');
    $libtime = trim($_POST['libtime'] ?? '20:30:00');
    $noname  = trim($_POST['noname'] ?? 'USN');

    if (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $libtime)) {
        $libtime = '20:30:00';
    }

    upsertSetup($conn, 'cname', $cname);
    upsertSetup($conn, 'libtime', $libtime);
    upsertSetup($conn, 'noname', $noname);

    if (isset($_POST['sessiontime']) && ctype_digit((string)$_POST['sessiontime'])) {
        $st = max(300, (int)$_POST['sessiontime']);
        upsertSetup($conn, 'sessiontime', (string)$st);
        $_SESSION['sessiontime'] = $st;
    }

    logEvent($conn, $actorRole, $actorId, 'Updated Basic Setup');
    header('Location: ../../setup.php?msg=1');
    exit();
}

if (isset($_POST['location'])) {
    $loc = trim($_POST['loc'] ?? '');
    if ($loc !== '') {
        $chk = $conn->prepare("SELECT COUNT(*) FROM `loc` WHERE `loc` = ?");
        $chk->bind_param("s", $loc);
        $chk->execute();
        if ((int)$chk->get_result()->fetch_row()[0] === 0) {
            $stmt = $conn->prepare("INSERT INTO `loc` (`loc`) VALUES (?)");
            $stmt->bind_param("s", $loc);
            $stmt->execute();
            logEvent($conn, $actorRole, $actorId, "Location Added: $loc");
        }
    }
    header('Location: ../../setup.php?msg=2');
    exit();
}

if (isset($_POST['updateCapacity'])) {
    $locId = (int)($_POST['loc_id'] ?? 0);
    $cap   = max(1, (int)($_POST['max_capacity'] ?? 100));
    $upd = $conn->prepare("UPDATE `loc` SET `max_capacity` = ? WHERE `id` = ?");
    $upd->bind_param("ii", $cap, $locId);
    $upd->execute();
    logEvent($conn, $actorRole, $actorId, "Updated Location #$locId Capacity -> $cap");
    header('Location: ../../setup.php?msg=2');
    exit();
}

if (isset($_POST['uploadBanner'])) {
    if (!empty($_FILES['banner_file']['tmp_name']) && is_uploaded_file($_FILES['banner_file']['tmp_name'])) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($_FILES['banner_file']['tmp_name']);
        $size  = (int)$_FILES['banner_file']['size'];
        if ($mime === 'image/png' && $size > 0 && $size <= 2 * 1024 * 1024) {
            $target = __DIR__ . '/../../assets/img/banner.png';
            if (function_exists('imagecreatefrompng')) {
                $src = @imagecreatefrompng($_FILES['banner_file']['tmp_name']);
                if ($src !== false) {
                    $w = imagesx($src);
                    $h = imagesy($src);
                    $maxW = 890;
                    $maxH = 150;
                    if ($w > $maxW || $h > $maxH) {
                        $scale = min($maxW / $w, $maxH / $h);
                        $newW = max(1, (int)round($w * $scale));
                        $newH = max(1, (int)round($h * $scale));
                        $dst = imagecreatetruecolor($newW, $newH);
                        imagealphablending($dst, false);
                        imagesavealpha($dst, true);
                        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
                        imagepng($dst, $target, 6);
                        imagedestroy($dst);
                    } else {
                        imagesavealpha($src, true);
                        imagepng($src, $target, 6);
                    }
                    imagedestroy($src);
                    logEvent($conn, $actorRole, $actorId, 'Uploaded & Optimized Banner Image');
                    header('Location: ../../setup.php?msg=3');
                    exit();
                }
            }
            move_uploaded_file($_FILES['banner_file']['tmp_name'], $target);
            logEvent($conn, $actorRole, $actorId, 'Uploaded Banner Image');
            header('Location: ../../setup.php?msg=3');
            exit();
        }
    }
    header('Location: ../../setup.php?msg=4');
    exit();
}

// Notice actions (require N01)
if (isset($_POST['addnews']) || isset($_POST['toggleNotice']) || isset($_POST['deleteNotice'])) {
    if (!in_array('N01', $userAccess, true)) {
        http_response_code(403);
        header('Location: ../../index.php');
        exit();
    }
}

if (isset($_POST['addnews'])) {
    $nhead = trim($_POST['nhead'] ?? '');
    $nbody = trim($_POST['nbody'] ?? '');
    $nfoot = trim($_POST['nfoot'] ?? '');
    $loc   = trim($_POST['loc'] ?? '');

    $upd = $conn->prepare("UPDATE `news` SET `status` = 'No' WHERE `status` = 'Yes' AND `loc` = ?");
    $upd->bind_param("s", $loc);
    $upd->execute();

    $status = 'Yes';
    $ins = $conn->prepare("INSERT INTO `news` (`edate`, `nhead`, `nbody`, `nfoot`, `status`, `loc`) VALUES (?, ?, ?, ?, ?, ?)");
    $ins->bind_param("ssssss", $edate, $nhead, $nbody, $nfoot, $status, $loc);
    $ins->execute();

    logEvent($conn, $actorRole, $actorId, "Notice Added ($loc): $nhead");
    header('Location: ../../notice.php?msg=1');
    exit();
}

if (isset($_POST['toggleNotice'])) {
    $id     = (int)($_POST['nid'] ?? 0);
    $status = $_POST['status'] ?? 'No';
    $loc    = trim($_POST['loc'] ?? '');
    $active = ($status === 'Yes') ? 'No' : 'Yes';

    if ($active === 'Yes') {
        $updAll = $conn->prepare("UPDATE `news` SET `status` = 'No' WHERE `status` = 'Yes' AND `loc` = ?");
        $updAll->bind_param("s", $loc);
        $updAll->execute();
    }

    $upd = $conn->prepare("UPDATE `news` SET `status` = ? WHERE `id` = ?");
    $upd->bind_param("si", $active, $id);
    $upd->execute();

    logEvent($conn, $actorRole, $actorId, "Notice #$id Status -> $active");
    header('Location: ../../notice.php?msg=2');
    exit();
}

if (isset($_POST['deleteNotice'])) {
    $id = (int)($_POST['nid'] ?? 0);
    $del = $conn->prepare("DELETE FROM `news` WHERE `id` = ?");
    $del->bind_param("i", $id);
    $del->execute();
    logEvent($conn, $actorRole, $actorId, "Notice Deleted: #$id");
    header('Location: ../../notice.php?msg=3');
    exit();
}

// Manual checkout / auto-checkout actions (require U02 or R01)
if (isset($_POST['manualCheckout'])) {
    if (!in_array('U02', $userAccess, true) && !in_array('R01', $userAccess, true)) {
        http_response_code(403);
        header('Location: ../../index.php');
        exit();
    }
    $sl = (int)($_POST['sl'] ?? 0);
    $nowTime = date('H:i:s');
    $upd = $conn->prepare("UPDATE `inout` SET `exit` = ?, `status` = 'OUT' WHERE `sl` = ? AND `status` = 'IN'");
    $upd->bind_param("si", $nowTime, $sl);
    $upd->execute();
    logEvent($conn, $actorRole, $actorId, "Manual Checkout: Entry #$sl");
    $returnTo = $_POST['return_to'] ?? 'today.php';
    if (!in_array($returnTo, ['today.php', 'index.php', 'register.php'], true)) {
        $returnTo = 'today.php';
    }
    header("Location: ../../$returnTo?msg=checkout&sl=$sl");
    exit();
}

if (isset($_POST['undoCheckout'])) {
    if (!in_array('U02', $userAccess, true) && !in_array('R01', $userAccess, true)) {
        http_response_code(403);
        header('Location: ../../index.php');
        exit();
    }
    $sl = (int)($_POST['sl'] ?? 0);
    $libtime = $_SESSION['libtime'] ?? '20:30:00';
    $upd = $conn->prepare("UPDATE `inout` SET `exit` = ?, `status` = 'IN' WHERE `sl` = ? AND `status` = 'OUT'");
    $upd->bind_param("si", $libtime, $sl);
    $upd->execute();
    logEvent($conn, $actorRole, $actorId, "Undo Checkout: Entry #$sl");
    $returnTo = $_POST['return_to'] ?? 'today.php';
    if (!in_array($returnTo, ['today.php', 'index.php', 'register.php'], true)) {
        $returnTo = 'today.php';
    }
    header("Location: ../../$returnTo?msg=undocheckout");
    exit();
}

if (isset($_POST['autoCheckoutAll'])) {
    if (!in_array('R01', $userAccess, true)) {
        http_response_code(403);
        header('Location: ../../index.php');
        exit();
    }
    $today = date('Y-m-d');
    $loc = $_SESSION['loc'] ?? 'Master';
    $libtime = $_SESSION['libtime'] ?? '20:30:00';
    $nowTime = date('H:i:s');
    $exitVal = $nowTime;

    if ($loc === 'Master') {
        $upd = $conn->prepare("UPDATE `inout` SET `exit` = ?, `status` = 'OUT' WHERE `status` = 'IN' AND (`date` < ? OR (`date` = ? AND ? >= ?))");
        $upd->bind_param("sssss", $exitVal, $today, $today, $nowTime, $libtime);
    } else {
        $upd = $conn->prepare("UPDATE `inout` SET `exit` = ?, `status` = 'OUT' WHERE `status` = 'IN' AND `loc` = ? AND (`date` < ? OR (`date` = ? AND ? >= ?))");
        $upd->bind_param("ssssss", $exitVal, $loc, $today, $today, $nowTime, $libtime);
    }
    $upd->execute();
    $affected = $upd->affected_rows;
    logEvent($conn, $actorRole, $actorId, "Auto-Checkout Closed $affected Sessions");
    header('Location: ../../index.php?msg=autocheckout&count=' . $affected);
    exit();
}

header('Location: ../../index.php');
exit();
