<?php
session_start();
$title = "Entry Register";
$acc_code = "U03";
$table = true;
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';

$slib  = $_SESSION['loc'] ?? '';
$fdate = trim($_GET['fdate'] ?? '');
$tdate = trim($_GET['tdate'] ?? '');
$limit = isset($_GET['limit']) ? min(5000, max(50, (int)$_GET['limit'])) : 500;

$hasDates = ($fdate !== '' && $tdate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fdate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tdate));

if ($slib === 'Master') {
    if ($hasDates) {
        $stmt = $conn->prepare("SELECT * FROM `inout` WHERE `date` BETWEEN ? AND ? ORDER BY `sl` DESC LIMIT ?");
        $stmt->bind_param("ssi", $fdate, $tdate, $limit);
    } else {
        $stmt = $conn->prepare("SELECT * FROM `inout` ORDER BY `sl` DESC LIMIT ?");
        $stmt->bind_param("i", $limit);
    }
} else {
    if ($hasDates) {
        $stmt = $conn->prepare("SELECT * FROM `inout` WHERE `loc` = ? AND `date` BETWEEN ? AND ? ORDER BY `sl` DESC LIMIT ?");
        $stmt->bind_param("sssi", $slib, $fdate, $tdate, $limit);
    } else {
        $stmt = $conn->prepare("SELECT * FROM `inout` WHERE `loc` = ? ORDER BY `sl` DESC LIMIT ?");
        $stmt->bind_param("si", $slib, $limit);
    }
}
$stmt->execute();
$result = $stmt->get_result();

$printMsg = ($_SESSION['lib'] ?? 'Library') . " Entry Register for $slib (Recent $limit entries)";
?>
<!-- MAIN CONTENT START -->
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-12">
        <div class="card">
          <div class="card-header card-header-info card-header-icon">
            <div class="card-icon">
              <i class="material-icons">assignment</i>
            </div>
            <h4 class="card-title">Entry Register</h4>
          </div>
          <div class="card-body">
            <form method="GET" action="register.php" class="form-inline mb-3">
              <label class="mr-2">From:</label>
              <input type="date" name="fdate" class="form-control mr-3" value="<?php echo e($fdate); ?>">
              <label class="mr-2">To:</label>
              <input type="date" name="tdate" class="form-control mr-3" value="<?php echo e($tdate); ?>">
              <label class="mr-2">Limit:</label>
              <select name="limit" class="form-control mr-3">
                <?php foreach ([100, 500, 1000, 2500, 5000] as $opt): ?>
                  <option value="<?php echo $opt; ?>" <?php echo $limit === $opt ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-sm btn-info mr-2">Filter</button>
              <a href="register.php" class="btn btn-sm btn-default">Reset</a>
            </form>

            <script type="text/javascript">var printMsg = <?php echo json_encode($printMsg); ?>;</script>
            <table id="datatables" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%" style="width:100%">
              <thead>
                <tr>
                  <th>Sl</th>
                  <th>USN</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Mobile</th>
                  <th>Date</th>
                  <th>Entry</th>
                  <th>Exit</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo (int)$row['sl']; ?></td>
                    <td><?php echo e($row['cardnumber']); ?></td>
                    <td><?php echo e($row['name']); ?></td>
                    <td><?php echo e($row['email']); ?></td>
                    <td><?php echo e($row['mob']); ?></td>
                    <td><?php echo e($row['date']); ?></td>
                    <td><?php echo e($row['entry']); ?></td>
                    <td><?php echo e($row['exit']); ?></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th></th><th></th><th></th><th></th><th></th><th></th><th></th><th></th>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- MAIN CONTENT ENDS -->
<?php
require_once __DIR__ . '/template/footer.php';
?>
