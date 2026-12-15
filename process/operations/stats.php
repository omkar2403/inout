<?php
$loc  = $_SESSION['loc'] ?? '';
$date = date('Y-m-d');

$stmt = $conn->prepare("
    SELECT
        COUNT(sl) AS total_visits,
        COALESCE(SUM(CASE WHEN status = 'IN' THEN 1 ELSE 0 END), 0) AS total_in,
        COALESCE(SUM(CASE WHEN status = 'IN' AND gender = 'M' THEN 1 ELSE 0 END), 0) AS male_in,
        COALESCE(SUM(CASE WHEN status = 'IN' AND gender = 'F' THEN 1 ELSE 0 END), 0) AS female_in
    FROM `inout`
    WHERE `date` = ? AND `loc` = ?
");
$stmt->bind_param("ss", $date, $loc);
$stmt->execute();
$statsRow = $stmt->get_result()->fetch_assoc();

$visit  = [(int)($statsRow['total_visits'] ?? 0)];
$tin    = [(int)($statsRow['total_in'] ?? 0)];
$male   = [(int)($statsRow['male_in'] ?? 0)];
$female = [(int)($statsRow['female_in'] ?? 0)];
