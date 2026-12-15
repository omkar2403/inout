<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: public, max-age=15');

require_once __DIR__ . '/../functions/dbconn.php';

$today = date('Y-m-d');

$stmt = $conn->prepare("
    SELECT
        l.loc,
        COALESCE(l.max_capacity, 100) AS max_capacity,
        COALESCE(COUNT(i.sl), 0) AS occupied
    FROM `loc` l
    LEFT JOIN `inout` i
      ON i.loc = l.loc AND i.date = ? AND i.status = 'IN'
    GROUP BY l.id, l.loc, l.max_capacity
    ORDER BY l.loc ASC
");
$stmt->bind_param("s", $today);
$stmt->execute();
$res = $stmt->get_result();

$locations = [];
$totalOccupied = 0;
$totalCapacity = 0;

while ($r = $res->fetch_assoc()) {
    $occ = (int)$r['occupied'];
    $cap = max(1, (int)$r['max_capacity']);
    $pct = round(($occ / $cap) * 100, 1);
    $status = $occ >= $cap ? 'Full' : ($pct >= 75 ? 'Busy' : 'Open');

    $locations[] = [
        'location'     => $r['loc'],
        'occupied'     => $occ,
        'max_capacity' => $cap,
        'available'    => max(0, $cap - $occ),
        'percent_full' => $pct,
        'status'       => $status,
    ];
    $totalOccupied += $occ;
    $totalCapacity += $cap;
}

echo json_encode([
    'date'           => $today,
    'updated_at'     => date('c'),
    'total_occupied' => $totalOccupied,
    'total_capacity' => $totalCapacity,
    'locations'      => $locations,
]);
