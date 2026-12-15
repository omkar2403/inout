<?php
session_start();
$title = "Dashboard";
$acc_code = "INDEX";
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/functions/csrf.php';
require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';

$today = date('Y-m-d');
$loc   = $_SESSION['loc'] ?? 'Master';
$isMaster = ($loc === 'Master');

// Summary KPIs for today
if ($isMaster) {
    $kpiStmt = $conn->prepare("
        SELECT
            COUNT(sl) AS total_visits,
            COUNT(DISTINCT cardnumber) AS unique_visitors,
            COALESCE(SUM(CASE WHEN status = 'IN' THEN 1 ELSE 0 END), 0) AS currently_in,
            COALESCE(SUM(CASE WHEN gender = 'M' THEN 1 ELSE 0 END), 0) AS male_visits,
            COALESCE(SUM(CASE WHEN gender = 'F' THEN 1 ELSE 0 END), 0) AS female_visits
        FROM `inout`
        WHERE `date` = ?
    ");
    $kpiStmt->bind_param("s", $today);
} else {
    $kpiStmt = $conn->prepare("
        SELECT
            COUNT(sl) AS total_visits,
            COUNT(DISTINCT cardnumber) AS unique_visitors,
            COALESCE(SUM(CASE WHEN status = 'IN' THEN 1 ELSE 0 END), 0) AS currently_in,
            COALESCE(SUM(CASE WHEN gender = 'M' THEN 1 ELSE 0 END), 0) AS male_visits,
            COALESCE(SUM(CASE WHEN gender = 'F' THEN 1 ELSE 0 END), 0) AS female_visits
        FROM `inout`
        WHERE `date` = ? AND `loc` = ?
    ");
    $kpiStmt->bind_param("ss", $today, $loc);
}
$kpiStmt->execute();
$kpi = $kpiStmt->get_result()->fetch_assoc() ?: [];

// Hourly entries chart data (08:00 to 21:00)
$hours = [];
for ($h = 8; $h <= 21; $h++) {
    $hours[$h] = 0;
}
if ($isMaster) {
    $hrStmt = $conn->prepare("SELECT HOUR(`entry`) AS hr, COUNT(sl) AS cnt FROM `inout` WHERE `date` = ? GROUP BY hr ORDER BY hr ASC");
    $hrStmt->bind_param("s", $today);
} else {
    $hrStmt = $conn->prepare("SELECT HOUR(`entry`) AS hr, COUNT(sl) AS cnt FROM `inout` WHERE `date` = ? AND `loc` = ? GROUP BY hr ORDER BY hr ASC");
    $hrStmt->bind_param("ss", $today, $loc);
}
$hrStmt->execute();
$hrRes = $hrStmt->get_result();
while ($r = $hrRes->fetch_assoc()) {
    $hrInt = (int)$r['hr'];
    if (isset($hours[$hrInt])) {
        $hours[$hrInt] = (int)$r['cnt'];
    }
}

// Top categories today
if ($isMaster) {
    $catStmt = $conn->prepare("SELECT COALESCE(NULLIF(cc,''), 'Uncategorized') AS category, COUNT(sl) AS cnt FROM `inout` WHERE `date` = ? GROUP BY category ORDER BY cnt DESC LIMIT 6");
    $catStmt->bind_param("s", $today);
} else {
    $catStmt = $conn->prepare("SELECT COALESCE(NULLIF(cc,''), 'Uncategorized') AS category, COUNT(sl) AS cnt FROM `inout` WHERE `date` = ? AND `loc` = ? GROUP BY category ORDER BY cnt DESC LIMIT 6");
    $catStmt->bind_param("ss", $today, $loc);
}
$catStmt->execute();
$catRes = $catStmt->get_result();

// Currently checked-in patrons (top 15)
if ($isMaster) {
    $inStmt = $conn->prepare("SELECT sl, cardnumber, name, loc, entry FROM `inout` WHERE `status` = 'IN' AND `date` = ? ORDER BY `entry` DESC LIMIT 15");
    $inStmt->bind_param("s", $today);
} else {
    $inStmt = $conn->prepare("SELECT sl, cardnumber, name, loc, entry FROM `inout` WHERE `status` = 'IN' AND `date` = ? AND `loc` = ? ORDER BY `entry` DESC LIMIT 15");
    $inStmt->bind_param("ss", $today, $loc);
}
$inStmt->execute();
$inRes = $inStmt->get_result();
?>
<!-- MAIN CONTENT START -->
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-12 d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h4 class="m-0">Welcome, <?php echo e($_SESSION['user_name'] ?? ''); ?> <small class="text-muted">(<?php echo e($loc); ?>)</small></h4>
        <div class="d-flex align-items-center" style="gap:8px;">
          <a href="muster.php" target="_blank" class="btn btn-sm btn-info">
            <i class="material-icons">print</i> Muster List
          </a>
          <?php if (in_array('R01', $user_access, true)): ?>
            <form method="POST" action="process/operations/process.php" data-confirm-title="Run Auto-Checkout?" data-confirm-text="This will close all overdue open IN sessions." data-confirm-btn="Run Auto-Checkout" style="display:inline;">
              <?php echo csrf_field(); ?>
              <button type="submit" name="autoCheckoutAll" class="btn btn-sm btn-warning">
                <i class="material-icons">logout</i> Run Auto-Checkout
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-lg-3 col-md-6 col-sm-6">
        <div class="card card-stats">
          <div class="card-header card-header-success card-header-icon">
            <div class="card-icon"><i class="material-icons">people</i></div>
            <p class="card-category">Currently Inside</p>
            <h3 class="card-title"><?php echo (int)($kpi['currently_in'] ?? 0); ?></h3>
          </div>
          <div class="card-footer"><div class="stats"><i class="material-icons">update</i> Active today</div></div>
        </div>
      </div>
      <div class="col-lg-3 col-md-6 col-sm-6">
        <div class="card card-stats">
          <div class="card-header card-header-info card-header-icon">
            <div class="card-icon"><i class="material-icons">login</i></div>
            <p class="card-category">Today's Visits</p>
            <h3 class="card-title"><?php echo (int)($kpi['total_visits'] ?? 0); ?></h3>
          </div>
          <div class="card-footer"><div class="stats"><i class="material-icons">date_range</i> <?php echo e($today); ?></div></div>
        </div>
      </div>
      <div class="col-lg-3 col-md-6 col-sm-6">
        <div class="card card-stats">
          <div class="card-header card-header-rose card-header-icon">
            <div class="card-icon"><i class="material-icons">badge</i></div>
            <p class="card-category">Unique Visitors</p>
            <h3 class="card-title"><?php echo (int)($kpi['unique_visitors'] ?? 0); ?></h3>
          </div>
          <div class="card-footer"><div class="stats"><i class="material-icons">verified_user</i> Distinct cards</div></div>
        </div>
      </div>
      <div class="col-lg-3 col-md-6 col-sm-6">
        <div class="card card-stats">
          <div class="card-header card-header-warning card-header-icon">
            <div class="card-icon"><i class="material-icons">wc</i></div>
            <p class="card-category">M / F Today</p>
            <h3 class="card-title"><?php echo (int)($kpi['male_visits'] ?? 0); ?> / <?php echo (int)($kpi['female_visits'] ?? 0); ?></h3>
          </div>
          <div class="card-footer"><div class="stats"><i class="material-icons">bar_chart</i> Gender split</div></div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-8">
        <div class="card">
          <div class="card-header card-header-info">
            <h4 class="card-title">Today's Hourly Footfall</h4>
            <p class="card-category">Entries by hour (08:00 - 21:00)</p>
          </div>
          <div class="card-body">
            <div class="ct-chart" id="hourlyFootfallChart" style="height: 240px;"></div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card">
          <div class="card-header card-header-rose">
            <h4 class="card-title">Top Categories Today</h4>
          </div>
          <div class="card-body">
            <table class="table table-sm">
              <thead><tr><th>Category</th><th class="text-right">Visits</th></tr></thead>
              <tbody>
                <?php if ($catRes->num_rows > 0): ?>
                  <?php while ($cat = $catRes->fetch_assoc()): ?>
                    <tr><td><?php echo e($cat['category']); ?></td><td class="text-right"><?php echo (int)$cat['cnt']; ?></td></tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr><td colspan="2" class="text-muted text-center">No visits recorded today</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-12">
        <div class="card">
          <div class="card-header card-header-success card-header-icon">
            <div class="card-icon"><i class="material-icons">how_to_reg</i></div>
            <h4 class="card-title">Currently Checked In (Latest 15)</h4>
          </div>
          <div class="card-body table-responsive">
            <table class="table table-hover">
              <thead>
                <tr><th>Card No</th><th>Name</th><th>Location</th><th>Entry Time</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php if ($inRes->num_rows > 0): ?>
                  <?php while ($p = $inRes->fetch_assoc()): ?>
                    <tr>
                      <td><?php echo e($p['cardnumber']); ?></td>
                      <td><?php echo e($p['name']); ?></td>
                      <td><?php echo e($p['loc']); ?></td>
                      <td><?php echo e($p['entry']); ?></td>
                      <td>
                        <?php if (in_array('U02', $user_access, true) || in_array('R01', $user_access, true)): ?>
                          <form method="POST" action="process/operations/process.php" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="sl" value="<?php echo (int)$p['sl']; ?>">
                            <input type="hidden" name="return_to" value="index.php">
                            <button type="submit" name="manualCheckout" class="btn btn-sm btn-danger">Check Out</button>
                          </form>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr><td colspan="5" class="text-muted text-center">No patrons currently checked in</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- MAIN CONTENT ENDS -->
<?php
if (isset($_GET['msg']) && isset($_SESSION['user_name'])) {
    $msg = $_GET['msg'];
    $userNameJs = json_encode($_SESSION['user_name']);
    if ($msg === 'Evening') {
        echo "<script>showNotification('top','right','Good Evening ' + {$userNameJs}, 'info');</script>";
    } elseif ($msg === 'Morning') {
        echo "<script>showNotification('top','right','Good Morning ' + {$userNameJs}, 'info');</script>";
    } elseif ($msg === 'Noon') {
        echo "<script>showNotification('top','right','Good Afternoon ' + {$userNameJs}, 'info');</script>";
    } elseif ($msg === 'autocheckout') {
        $cnt = (int)($_GET['count'] ?? 0);
        echo "<script>showNotification('top','right','Auto-checkout closed {$cnt} session(s).', 'success');</script>";
    } elseif ($msg === 'checkout') {
        $slUndo = (int)($_GET['sl'] ?? 0);
        echo "<script>showNotification('top','right','Patron checked out successfully.', 'success');</script>";
        if ($slUndo > 0) {
            echo '<div class="alert alert-warning d-flex justify-content-between align-items-center" style="position:fixed;bottom:20px;right:20px;z-index:9999;min-width:260px;">'
                . '<span>Entry #' . $slUndo . ' checked out.</span>'
                . '<form method="POST" action="process/operations/process.php" style="margin:0 0 0 12px;">'
                . csrf_field()
                . '<input type="hidden" name="sl" value="' . $slUndo . '">'
                . '<input type="hidden" name="return_to" value="index.php">'
                . '<button type="submit" name="undoCheckout" class="btn btn-sm btn-dark">Undo</button>'
                . '</form></div>';
        }
    } elseif ($msg === 'undocheckout') {
        echo "<script>showNotification('top','right','Check-out undone. Patron is back IN.', 'info');</script>";
    }
}
require_once __DIR__ . '/template/footer.php';
?>
<script>
  $(document).ready(function() {
    if (window.Chartist && document.getElementById('hourlyFootfallChart')) {
      new Chartist.Bar('#hourlyFootfallChart', {
        labels: <?php echo json_encode(array_map(fn($h) => sprintf('%02d', $h), array_keys($hours))); ?>,
        series: [<?php echo json_encode(array_values($hours)); ?>]
      }, {
        axisY: { onlyInteger: true, offset: 30 },
        chartPadding: { top: 15, right: 15, bottom: 5, left: 10 }
      });
    }
  });
</script>
