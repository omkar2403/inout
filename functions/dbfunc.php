<?php
function getroles(mysqli $conn): mysqli_result {
    $stmt = $conn->prepare("SELECT * FROM `roles` ORDER BY `id` ASC");
    $stmt->execute();
    return $stmt->get_result();
}

function getspecificrole(mysqli $conn, int $id): mysqli_result {
    $stmt = $conn->prepare("SELECT * FROM `roles` WHERE `id` = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result();
}

function getusers(mysqli $conn): mysqli_result {
    $stmt = $conn->prepare("SELECT * FROM `users` ORDER BY `id` ASC");
    $stmt->execute();
    return $stmt->get_result();
}

function getspecificuser(mysqli $conn, int $id): mysqli_result {
    $stmt = $conn->prepare("SELECT * FROM `users` WHERE `id` = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result();
}

function getData(mysqli $conn, string $table): mysqli_result {
    $allowedTables = ['inout', 'loc', 'log', 'news', 'roles', 'setup', 'users'];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException("Invalid table name: " . $table);
    }
    $result = $conn->query("SELECT * FROM `$table`");
    return $result;
}

function getDataById(mysqli $conn, string $table, int $id): mysqli_result {
    $allowedTables = ['loc', 'log', 'news', 'roles', 'users'];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException("Invalid table name: " . $table);
    }
    $stmt = $conn->prepare("SELECT * FROM `$table` WHERE `id` = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result();
}

function setupStats(mysqli $conn): array {
    $map = [
        'cname'       => 'College Name here',
        'libtime'     => '20:30:00',
        'noname'      => 'USN',
        'banner'      => 'false',
        'activedash'  => 'quote',
        'sessiontime' => '7200',
        'cooldown'    => '10',
    ];
    $result = $conn->query("SELECT `var`, `value` FROM `setup`");
    while ($row = $result->fetch_assoc()) {
        $map[$row['var']] = $row['value'];
    }
    return [
        $map['cname'],
        $map['libtime'],
        $map['noname'],
        $map['banner'],
        $map['activedash'],
        $map['sessiontime'],
        $map['cooldown'],
    ];
}

function getNews(mysqli $conn, int $limit = 20): mysqli_result {
    $stmt = $conn->prepare("SELECT * FROM `news` ORDER BY `id` DESC LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function checknews(mysqli $conn, string $loc): ?array {
    $stmt = $conn->prepare("SELECT * FROM `news` WHERE (`loc` = ? OR `loc` = 'ALL') AND `status` = 'Yes' ORDER BY `id` DESC LIMIT 1");
    $stmt->bind_param("s", $loc);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    return $row ?: null;
}

function getBackupData(mysqli $conn, string $table = 'log', int $limit = 10): mysqli_result {
    if ($table !== 'log') {
        throw new InvalidArgumentException("Invalid backup log table.");
    }
    $action = 'Database Backup Done';
    $stmt = $conn->prepare("SELECT * FROM `log` WHERE `action` = ? ORDER BY `id` DESC LIMIT ?");
    $stmt->bind_param("si", $action, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function logthis(mysqli $conn, int $id, string $date, string $time, string $usertype, string|int $userid, string $action): bool {
    $useridStr = (string)$userid;
    $stmt = $conn->prepare("INSERT INTO `log` (`id`, `date`, `time`, `usertype`, `userid`, `action`) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $id, $date, $time, $usertype, $useridStr, $action);
    return $stmt->execute();
}

function logEvent(mysqli $conn, string $usertype, string|int $userid, string $action): bool {
    $date = date('Y-m-d');
    $time = date('H:i:s');
    $useridStr = (string)$userid;
    $stmt = $conn->prepare("INSERT INTO `log` (`date`, `time`, `usertype`, `userid`, `action`) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $date, $time, $usertype, $useridStr, $action);
    return $stmt->execute();
}
