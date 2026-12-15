<?php
session_start();
$title = "Muster List";
$acc_code = "U02";
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/general.php';

$today = date('Y-m-d');
$loc   = $_SESSION['loc'] ?? 'Master';
$lib   = $_SESSION['lib'] ?? 'Library';

if ($loc === 'Master') {
    $stmt = $conn->prepare("
        SELECT `cardnumber`, `name`, `loc`, `entry`, `mob`, `cc`
        FROM `inout`
        WHERE `status` = 'IN' AND `date` = ?
        ORDER BY `loc` ASC, `entry` ASC
    ");
    $stmt->bind_param("s", $today);
} else {
    $stmt = $conn->prepare("
        SELECT `cardnumber`, `name`, `loc`, `entry`, `mob`, `cc`
        FROM `inout`
        WHERE `status` = 'IN' AND `date` = ? AND `loc` = ?
        ORDER BY `entry` ASC
    ");
    $stmt->bind_param("ss", $today, $loc);
}
$stmt->execute();
$res = $stmt->get_result();

$grouped = [];
$total = 0;
while ($r = $res->fetch_assoc()) {
    $grouped[$r['loc']][] = $r;
    $total++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Emergency Muster List — <?php echo e($today); ?></title>
  <link href="assets/css/material-dashboard.min.css" rel="stylesheet">
  <style>
    body { background: #fff; color: #111; padding: 24px; }
    .muster-header { border-bottom: 2px solid #222; padding-bottom: 12px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-end; }
    @media print {
      .no-print { display: none !important; }
      body { padding: 0; }
    }
  </style>
</head>
<body>
  <div class="muster-header">
    <div>
      <h2 style="margin:0; font-weight:700;"><?php echo e($lib); ?> — Emergency Muster List</h2>
      <p style="margin:4px 0 0;">Date: <strong><?php echo e($today); ?></strong> &nbsp;|&nbsp; Generated: <strong><?php echo e(date('H:i:s')); ?></strong> &nbsp;|&nbsp; Total Inside: <strong><?php echo $total; ?></strong></p>
    </div>
    <div class="no-print">
      <button onclick="window.print()" class="btn btn-primary btn-sm">Print</button>
      <a href="index.php" class="btn btn-default btn-sm">Back to Dashboard</a>
    </div>
  </div>

  <?php if (empty($grouped)): ?>
    <p class="text-muted">No patrons are currently checked in.</p>
  <?php else: ?>
    <?php foreach ($grouped as $locationName => $people): ?>
      <h4 style="margin-top:20px; font-weight:600;"><?php echo e($locationName); ?> (<?php echo count($people); ?>)</h4>
      <table class="table table-bordered table-sm">
        <thead>
          <tr><th style="width:40px;">#</th><th>Card No</th><th>Name</th><th>Category</th><th>Mobile</th><th>Entry Time</th><th style="width:90px;">Accounted</th></tr>
        </thead>
        <tbody>
          <?php $i = 1; foreach ($people as $p): ?>
            <tr>
              <td><?php echo $i++; ?></td>
              <td><?php echo e($p['cardnumber']); ?></td>
              <td><?php echo e($p['name']); ?></td>
              <td><?php echo e($p['cc']); ?></td>
              <td><?php echo e($p['mob']); ?></td>
              <td><?php echo e($p['entry']); ?></td>
              <td></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
