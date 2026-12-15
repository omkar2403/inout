<?php
session_start();
$title = "Report";
$acc_code = "R01";
$table = true;
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/functions/csrf.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
}

$slib  = $_SESSION['loc'] ?? '';
$cname = $_SESSION['lib'] ?? 'Library';

function parse_input_date(string $raw): string {
    $clean = str_replace('/', '-', trim($raw));
    $ts = strtotime($clean);
    return $ts ? date('Y-m-d', $ts) : date('Y-m-d');
}

$reportType = null;
$result     = null;
$maleTotal  = 0;
$femTotal   = 0;
$visitTotal = 0;
$fdate      = '';
$tdate      = '';
$usn        = '';

if (isset($_POST['datewiseRep'])) {
    $reportType = 'datewise';
    $title = "Date wise Reports";
    $fdate = parse_input_date($_POST['fdate'] ?? '');
    $tdate = parse_input_date($_POST['tdate'] ?? '');
    $ftimeRaw = trim($_POST['ftime'] ?? '');
    $ttimeRaw = trim($_POST['ttime'] ?? '');
    $ftime = ($ftimeRaw === '') ? '00:00:00' : date('H:i:s', strtotime($ftimeRaw));
    $ttime = ($ttimeRaw === '') ? '23:59:59' : date('H:i:s', strtotime($ttimeRaw));

    if ($slib === 'Master') {
        $sumStmt = $conn->prepare("
            SELECT
                COUNT(sl) AS visits,
                COALESCE(SUM(CASE WHEN gender = 'M' THEN 1 ELSE 0 END), 0) AS males,
                COALESCE(SUM(CASE WHEN gender = 'F' THEN 1 ELSE 0 END), 0) AS females
            FROM `inout`
            WHERE (`entry` BETWEEN ? AND ?) AND (`date` BETWEEN ? AND ?)
        ");
        $sumStmt->bind_param("ssss", $ftime, $ttime, $fdate, $tdate);

        $dataStmt = $conn->prepare("
            SELECT * FROM `inout`
            WHERE (`entry` BETWEEN ? AND ?) AND (`date` BETWEEN ? AND ?)
            ORDER BY `date` ASC, `entry` ASC
        ");
        $dataStmt->bind_param("ssss", $ftime, $ttime, $fdate, $tdate);
    } else {
        $sumStmt = $conn->prepare("
            SELECT
                COUNT(sl) AS visits,
                COALESCE(SUM(CASE WHEN gender = 'M' THEN 1 ELSE 0 END), 0) AS males,
                COALESCE(SUM(CASE WHEN gender = 'F' THEN 1 ELSE 0 END), 0) AS females
            FROM `inout`
            WHERE (`entry` BETWEEN ? AND ?) AND (`date` BETWEEN ? AND ?) AND `loc` = ?
        ");
        $sumStmt->bind_param("sssss", $ftime, $ttime, $fdate, $tdate, $slib);

        $dataStmt = $conn->prepare("
            SELECT * FROM `inout`
            WHERE (`entry` BETWEEN ? AND ?) AND (`date` BETWEEN ? AND ?) AND `loc` = ?
            ORDER BY `date` ASC, `entry` ASC
        ");
        $dataStmt->bind_param("sssss", $ftime, $ttime, $fdate, $tdate, $slib);
    }
    $sumStmt->execute();
    $sumRow = $sumStmt->get_result()->fetch_assoc();
    $visitTotal = (int)($sumRow['visits'] ?? 0);
    $maleTotal  = (int)($sumRow['males'] ?? 0);
    $femTotal   = (int)($sumRow['females'] ?? 0);

    $dataStmt->execute();
    $result = $dataStmt->get_result();
} elseif (isset($_POST['studentRep'])) {
    $usn   = strtoupper(trim($_POST['usn'] ?? ''));
    $title = "Report For USN: " . $usn;
    $fdate = parse_input_date($_POST['fdate'] ?? '');
    $tdate = parse_input_date($_POST['tdate'] ?? '');
    $flag  = $_POST['rtype'] ?? 'Short';

    if ($flag === 'Short') {
        $reportType = 'student_short';
        // Single atomic GROUP BY query — replaces shared tmp1 table & TRUNCATE race condition
        if ($slib === 'Master') {
            $stmt = $conn->prepare("
                SELECT `date`, DAYNAME(`date`) AS dayname, SUM(GREATEST(TIME_TO_SEC(SUBTIME(`exit`, `entry`)), 0)) AS total_secs
                FROM `inout`
                WHERE `cardnumber` = ? AND `date` BETWEEN ? AND ?
                GROUP BY `date`
                ORDER BY `date` ASC
            ");
            $stmt->bind_param("sss", $usn, $fdate, $tdate);
        } else {
            $stmt = $conn->prepare("
                SELECT `date`, DAYNAME(`date`) AS dayname, SUM(GREATEST(TIME_TO_SEC(SUBTIME(`exit`, `entry`)), 0)) AS total_secs
                FROM `inout`
                WHERE `cardnumber` = ? AND (`date` BETWEEN ? AND ?) AND `loc` = ?
                GROUP BY `date`
                ORDER BY `date` ASC
            ");
            $stmt->bind_param("ssss", $usn, $fdate, $tdate, $slib);
        }
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $reportType = 'student_detail';
        if ($slib === 'Master') {
            $stmt = $conn->prepare("
                SELECT `date`, SUBTIME(`exit`, `entry`) AS duration, `exit`, `entry`, DAYNAME(`date`) AS dayname, `loc`
                FROM `inout`
                WHERE `cardnumber` = ? AND `date` BETWEEN ? AND ?
                ORDER BY `date` ASC, `entry` ASC
            ");
            $stmt->bind_param("sss", $usn, $fdate, $tdate);
        } else {
            $stmt = $conn->prepare("
                SELECT `date`, SUBTIME(`exit`, `entry`) AS duration, `exit`, `entry`, DAYNAME(`date`) AS dayname, `loc`
                FROM `inout`
                WHERE `cardnumber` = ? AND (`date` BETWEEN ? AND ?) AND `loc` = ?
                ORDER BY `date` ASC, `entry` ASC
            ");
            $stmt->bind_param("ssss", $usn, $fdate, $tdate, $slib);
        }
        $stmt->execute();
        $result = $stmt->get_result();
    }
} elseif (isset($_POST['statRep'])) {
    $reportType = 'stat';
    $title = "Statistical Reports";
    $fdate = parse_input_date($_POST['fdate'] ?? '');
    $tdate = parse_input_date($_POST['tdate'] ?? '');

    // Single aggregated query — eliminates N+1 per-day/per-location query storm
    if ($slib === 'Master') {
        $stmt = $conn->prepare("
            SELECT
                `date`,
                DAYNAME(`date`) AS dayname,
                `loc`,
                COALESCE(SUM(CASE WHEN `gender` = 'M' THEN 1 ELSE 0 END), 0) AS males,
                COALESCE(SUM(CASE WHEN `gender` = 'F' THEN 1 ELSE 0 END), 0) AS females,
                COUNT(`sl`) AS visits
            FROM `inout`
            WHERE `date` BETWEEN ? AND ?
            GROUP BY `date`, `loc`
            ORDER BY `loc` ASC, `date` ASC
        ");
        $stmt->bind_param("ss", $fdate, $tdate);
    } else {
        $stmt = $conn->prepare("
            SELECT
                `date`,
                DAYNAME(`date`) AS dayname,
                `loc`,
                COALESCE(SUM(CASE WHEN `gender` = 'M' THEN 1 ELSE 0 END), 0) AS males,
                COALESCE(SUM(CASE WHEN `gender` = 'F' THEN 1 ELSE 0 END), 0) AS females,
                COUNT(`sl`) AS visits
            FROM `inout`
            WHERE `date` BETWEEN ? AND ? AND `loc` = ?
            GROUP BY `date`, `loc`
            ORDER BY `date` ASC
        ");
        $stmt->bind_param("sss", $fdate, $tdate, $slib);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} elseif (isset($_POST['catBranchRep'])) {
    $reportType = 'cat_branch';
    $title = "Category & Branch Summary";
    $fdate = parse_input_date($_POST['fdate'] ?? '');
    $tdate = parse_input_date($_POST['tdate'] ?? '');

    if ($slib === 'Master') {
        $stmt = $conn->prepare("
            SELECT
                COALESCE(NULLIF(`cc`, ''), 'Uncategorized') AS category,
                COALESCE(NULLIF(`branch`, ''), 'Unknown') AS branch_name,
                COUNT(`sl`) AS visits,
                COUNT(DISTINCT `cardnumber`) AS unique_visitors,
                ROUND(AVG(GREATEST(TIME_TO_SEC(SUBTIME(`exit`, `entry`)), 0)) / 60, 1) AS avg_mins
            FROM `inout`
            WHERE `date` BETWEEN ? AND ?
            GROUP BY category, branch_name
            ORDER BY visits DESC
        ");
        $stmt->bind_param("ss", $fdate, $tdate);
    } else {
        $stmt = $conn->prepare("
            SELECT
                COALESCE(NULLIF(`cc`, ''), 'Uncategorized') AS category,
                COALESCE(NULLIF(`branch`, ''), 'Unknown') AS branch_name,
                COUNT(`sl`) AS visits,
                COUNT(DISTINCT `cardnumber`) AS unique_visitors,
                ROUND(AVG(GREATEST(TIME_TO_SEC(SUBTIME(`exit`, `entry`)), 0)) / 60, 1) AS avg_mins
            FROM `inout`
            WHERE `date` BETWEEN ? AND ? AND `loc` = ?
            GROUP BY category, branch_name
            ORDER BY visits DESC
        ");
        $stmt->bind_param("sss", $fdate, $tdate, $slib);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} elseif (isset($_POST['heatmapRep'])) {
    $reportType = 'heatmap';
    $title = "Peak Hours Heatmap";
    $fdate = parse_input_date($_POST['fdate'] ?? '');
    $tdate = parse_input_date($_POST['tdate'] ?? '');

    if ($slib === 'Master') {
        $stmt = $conn->prepare("
            SELECT DAYOFWEEK(`date`) AS dow, HOUR(`entry`) AS hr, COUNT(`sl`) AS cnt
            FROM `inout`
            WHERE `date` BETWEEN ? AND ?
            GROUP BY dow, hr
        ");
        $stmt->bind_param("ss", $fdate, $tdate);
    } else {
        $stmt = $conn->prepare("
            SELECT DAYOFWEEK(`date`) AS dow, HOUR(`entry`) AS hr, COUNT(`sl`) AS cnt
            FROM `inout`
            WHERE `date` BETWEEN ? AND ? AND `loc` = ?
            GROUP BY dow, hr
        ");
        $stmt->bind_param("sss", $fdate, $tdate, $slib);
    }
    $stmt->execute();
    $heatRes = $stmt->get_result();
    $heatMatrix = [];
    $heatMax = 1;
    while ($hRow = $heatRes->fetch_assoc()) {
        $d = (int)$hRow['dow'];
        $h = (int)$hRow['hr'];
        $c = (int)$hRow['cnt'];
        $heatMatrix[$d][$h] = $c;
        if ($c > $heatMax) {
            $heatMax = $c;
        }
    }
    $table = false;
} elseif (isset($_POST['overstayRep'])) {
    $reportType = 'overstay';
    $minHours = max(1, min(24, (int)($_POST['min_hours'] ?? 4)));
    $minSecs  = $minHours * 3600;
    $title = "Overstay Report (≥ {$minHours} hours)";
    $fdate = parse_input_date($_POST['fdate'] ?? '');
    $tdate = parse_input_date($_POST['tdate'] ?? '');

    if ($slib === 'Master') {
        $stmt = $conn->prepare("
            SELECT `cardnumber`, `name`, `date`, `entry`, `exit`, `loc`, `status`,
                   SUBTIME(`exit`, `entry`) AS duration
            FROM `inout`
            WHERE `date` BETWEEN ? AND ?
              AND TIME_TO_SEC(SUBTIME(`exit`, `entry`)) >= ?
            ORDER BY TIME_TO_SEC(SUBTIME(`exit`, `entry`)) DESC
        ");
        $stmt->bind_param("ssi", $fdate, $tdate, $minSecs);
    } else {
        $stmt = $conn->prepare("
            SELECT `cardnumber`, `name`, `date`, `entry`, `exit`, `loc`, `status`,
                   SUBTIME(`exit`, `entry`) AS duration
            FROM `inout`
            WHERE `date` BETWEEN ? AND ? AND `loc` = ?
              AND TIME_TO_SEC(SUBTIME(`exit`, `entry`)) >= ?
            ORDER BY TIME_TO_SEC(SUBTIME(`exit`, `entry`)) DESC
        ");
        $stmt->bind_param("sssi", $fdate, $tdate, $slib, $minSecs);
    }
    $stmt->execute();
    $result = $stmt->get_result();
}

require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';
?>
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <?php if ($reportType === 'datewise' && $result): ?>
        <?php $printMsg = "$cname Datewise Inout System Report From $fdate To $tdate"; ?>
        <script>var printMsg = <?php echo json_encode($printMsg); ?>;</script>
        <div class="col-md-12">
          <div class="card">
            <div class="card-header card-header-info card-header-icon">
              <div class="card-icon"><i class="material-icons">assignment</i></div>
              <h4 class="card-title"><?php echo e($title); ?> (<?php echo e($fdate); ?> to <?php echo e($tdate); ?>)</h4>
            </div>
            <div class="card-body">
              <table id="datatables" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%">
                <thead>
                  <tr>
                    <th>USN</th><th>Name</th><th>Date</th><th>Entry</th><th>Exit</th><th>Location</th><th>Category</th><th>Branch</th>
                  </tr>
                </thead>
                <tbody>
                  <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                      <td><?php echo e($row['cardnumber']); ?></td>
                      <td><?php echo e($row['name']); ?></td>
                      <td><?php echo e($row['date']); ?></td>
                      <td><?php echo e($row['entry']); ?></td>
                      <td><?php echo e($row['exit']); ?></td>
                      <td><?php echo e($row['loc']); ?></td>
                      <td><?php echo e($row['cc']); ?></td>
                      <td><?php echo e($row['branch']); ?></td>
                    </tr>
                  <?php endwhile; ?>
                  <tr>
                    <td><strong>Total</strong></td><td><strong><?php echo $visitTotal; ?></strong></td>
                    <td><strong>Male</strong></td><td><strong><?php echo $maleTotal; ?></strong></td>
                    <td><strong>Female</strong></td><td><strong><?php echo $femTotal; ?></strong></td>
                    <td></td><td></td>
                  </tr>
                </tbody>
                <tfoot><tr><th></th><th></th><th></th><th></th><th></th><th></th><th></th><th></th></tr></tfoot>
              </table>
            </div>
          </div>
        </div>
      <?php elseif ($reportType === 'student_short' && $result): ?>
        <?php $printMsg = "$cname Short Datewise Student Report For $usn From $fdate To $tdate"; ?>
        <script>var printMsg = <?php echo json_encode($printMsg); ?>;</script>
        <div class="col-md-8 ml-auto mr-auto">
          <div class="card">
            <div class="card-header card-header-info card-header-icon">
              <div class="card-icon"><i class="material-icons">assignment</i></div>
              <h4 class="card-title"><?php echo e($title); ?></h4>
            </div>
            <div class="card-body">
              <table id="datatables" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%">
                <thead><tr><th>Date</th><th>Day</th><th>Total Hours</th></tr></thead>
                <tbody>
                  <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                    $secs = (int)$row['total_secs'];
                    $hours = intdiv($secs, 3600);
                    $mins  = intdiv($secs % 3600, 60);
                    $tot   = sprintf('%02d:%02d', $hours, $mins);
                    ?>
                    <tr>
                      <td><?php echo e($row['date']); ?></td>
                      <td><?php echo e($row['dayname']); ?></td>
                      <td><?php echo e($tot); ?> Hours</td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
                <tfoot><tr><th></th><th></th><th></th></tr></tfoot>
              </table>
            </div>
          </div>
        </div>
      <?php elseif ($reportType === 'student_detail' && $result): ?>
        <?php $printMsg = "$cname Detailed Inout System Report for $usn From $fdate To $tdate"; ?>
        <script>var printMsg = <?php echo json_encode($printMsg); ?>;</script>
        <div class="col-md-12">
          <div class="card">
            <div class="card-header card-header-info card-header-icon">
              <div class="card-icon"><i class="material-icons">assignment</i></div>
              <h4 class="card-title">Detailed <?php echo e($title); ?></h4>
            </div>
            <div class="card-body">
              <table id="datatables" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%">
                <thead><tr><th>Date</th><th>Day</th><th>Entry</th><th>Exit</th><th>Total Time</th><th>Location</th></tr></thead>
                <tbody>
                  <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                      <td><?php echo e($row['date']); ?></td>
                      <td><?php echo e($row['dayname']); ?></td>
                      <td><?php echo e($row['entry']); ?></td>
                      <td><?php echo e($row['exit']); ?></td>
                      <td><?php echo e($row['duration']); ?></td>
                      <td><?php echo e($row['loc']); ?></td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
                <tfoot><tr><th></th><th></th><th></th><th></th><th></th><th></th></tr></tfoot>
              </table>
            </div>
          </div>
        </div>
      <?php elseif ($reportType === 'stat' && $result): ?>
        <?php $printMsg = "$cname Statistical Inout System Report From $fdate To $tdate"; ?>
        <script>var printMsg = <?php echo json_encode($printMsg); ?>;</script>
        <div class="col-md-10 ml-auto mr-auto">
          <div class="card">
            <div class="card-header card-header-info card-header-icon">
              <div class="card-icon"><i class="material-icons">assignment</i></div>
              <h4 class="card-title">Statistical Reports (<?php echo e($fdate); ?> to <?php echo e($tdate); ?>)</h4>
            </div>
            <div class="card-body">
              <table id="datatables" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%">
                <thead><tr><th>Date</th><th>Day</th><th>Boys</th><th>Girls</th><th>Visits</th><th>Location</th></tr></thead>
                <tbody>
                  <?php
                  while ($row = $result->fetch_assoc()):
                      $maleTotal  += (int)$row['males'];
                      $femTotal   += (int)$row['females'];
                      $visitTotal += (int)$row['visits'];
                  ?>
                    <tr>
                      <td><?php echo e($row['date']); ?></td>
                      <td><?php echo e($row['dayname']); ?></td>
                      <td><?php echo (int)$row['males']; ?></td>
                      <td><?php echo (int)$row['females']; ?></td>
                      <td><?php echo (int)$row['visits']; ?></td>
                      <td><?php echo e($row['loc']); ?></td>
                    </tr>
                  <?php endwhile; ?>
                  <tr>
                    <td><strong>Total</strong></td><td>-</td>
                    <td><strong><?php echo $maleTotal; ?></strong></td>
                    <td><strong><?php echo $femTotal; ?></strong></td>
                    <td><strong><?php echo $visitTotal; ?></strong></td>
                    <td>-</td>
                  </tr>
                </tbody>
                <tfoot><tr><th></th><th></th><th></th><th></th><th></th><th></th></tr></tfoot>
              </table>
            </div>
          </div>
        </div>
      <?php elseif ($reportType === 'cat_branch' && $result): ?>
        <?php $printMsg = "$cname Category & Branch Summary From $fdate To $tdate"; ?>
        <script>var printMsg = <?php echo json_encode($printMsg); ?>;</script>
        <div class="col-md-10 ml-auto mr-auto">
          <div class="card">
            <div class="card-header card-header-info card-header-icon">
              <div class="card-icon"><i class="material-icons">pie_chart</i></div>
              <h4 class="card-title"><?php echo e($title); ?> (<?php echo e($fdate); ?> to <?php echo e($tdate); ?>)</h4>
            </div>
            <div class="card-body">
              <table id="datatables" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%">
                <thead><tr><th>Category</th><th>Branch</th><th>Total Visits</th><th>Unique Visitors</th><th>Avg Stay (mins)</th></tr></thead>
                <tbody>
                  <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                      <td><?php echo e($row['category']); ?></td>
                      <td><?php echo e($row['branch_name']); ?></td>
                      <td><?php echo (int)$row['visits']; ?></td>
                      <td><?php echo (int)$row['unique_visitors']; ?></td>
                      <td><?php echo e($row['avg_mins']); ?></td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
                <tfoot><tr><th></th><th></th><th></th><th></th><th></th></tr></tfoot>
              </table>
            </div>
          </div>
        </div>
      <?php elseif ($reportType === 'heatmap'): ?>
        <?php
        $dayLabels = [2 => 'Mon', 3 => 'Tue', 4 => 'Wed', 5 => 'Thu', 6 => 'Fri', 7 => 'Sat', 1 => 'Sun'];
        ?>
        <div class="col-md-12">
          <div class="card">
            <div class="card-header card-header-success card-header-icon">
              <div class="card-icon"><i class="material-icons">grid_on</i></div>
              <h4 class="card-title"><?php echo e($title); ?> (<?php echo e($fdate); ?> to <?php echo e($tdate); ?>)</h4>
            </div>
            <div class="card-body table-responsive">
              <table class="table table-bordered text-center table-sm">
                <thead>
                  <tr>
                    <th>Day \ Hour</th>
                    <?php for ($h = 8; $h <= 21; $h++): ?>
                      <th><?php echo sprintf('%02d', $h); ?></th>
                    <?php endfor; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($dayLabels as $dow => $label): ?>
                    <tr>
                      <th><?php echo $label; ?></th>
                      <?php for ($h = 8; $h <= 21; $h++):
                        $val = (int)($heatMatrix[$dow][$h] ?? 0);
                        $alpha = $val > 0 ? round(0.15 + ($val / $heatMax) * 0.75, 2) : 0;
                        $bg = $val > 0 ? "rgba(0, 150, 136, {$alpha})" : 'transparent';
                        $color = ($alpha >= 0.55) ? '#fff' : '#222';
                      ?>
                        <td style="background:<?php echo $bg; ?>; color:<?php echo $color; ?>; font-weight:<?php echo $val > 0 ? '600' : '400'; ?>;">
                          <?php echo $val > 0 ? $val : '·'; ?>
                        </td>
                      <?php endfor; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php elseif ($reportType === 'overstay' && $result): ?>
        <?php $printMsg = "$cname Overstay Report From $fdate To $tdate"; ?>
        <script>var printMsg = <?php echo json_encode($printMsg); ?>;</script>
        <div class="col-md-12">
          <div class="card">
            <div class="card-header card-header-warning card-header-icon">
              <div class="card-icon"><i class="material-icons">schedule</i></div>
              <h4 class="card-title"><?php echo e($title); ?> (<?php echo e($fdate); ?> to <?php echo e($tdate); ?>)</h4>
            </div>
            <div class="card-body">
              <table id="datatables" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%">
                <thead><tr><th>Card No</th><th>Name</th><th>Date</th><th>Entry</th><th>Exit</th><th>Duration</th><th>Location</th><th>Status</th></tr></thead>
                <tbody>
                  <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                      <td><?php echo e($row['cardnumber']); ?></td>
                      <td><?php echo e($row['name']); ?></td>
                      <td><?php echo e($row['date']); ?></td>
                      <td><?php echo e($row['entry']); ?></td>
                      <td><?php echo e($row['exit']); ?></td>
                      <td><?php echo e($row['duration']); ?></td>
                      <td><?php echo e($row['loc']); ?></td>
                      <td><?php echo e($row['status']); ?></td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
                <tfoot><tr><th></th><th></th><th></th><th></th><th></th><th></th><th></th><th></th></tr></tfoot>
              </table>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="col-md-12">
          <div class="alert alert-info">Please select a report from <a href="reports.php">Reports</a>.</div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<!-- MAIN CONTENT ENDS -->
<?php
require_once __DIR__ . '/template/footer.php';
?>
