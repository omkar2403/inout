<?php
session_start();
$title = "Today's Entry";
$acc_code = "U02";
$table = true;
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/functions/csrf.php';
require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';

$slib = $_SESSION['loc'] ?? '';
$displayDate = date('d-m-Y');
$queryDate   = date('Y-m-d');
$printMsg    = ($_SESSION['lib'] ?? 'Library') . " Today ($displayDate) Inout System Data";

if ($slib === 'Master') {
    $stmt = $conn->prepare("SELECT * FROM `inout` WHERE `date` = ? ORDER BY `sl` DESC");
    $stmt->bind_param("s", $queryDate);
} else {
    $stmt = $conn->prepare("SELECT * FROM `inout` WHERE `date` = ? AND `loc` = ? ORDER BY `sl` DESC");
    $stmt->bind_param("ss", $queryDate, $slib);
}
$stmt->execute();
$result = $stmt->get_result();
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
            <h4 class="card-title">Today's In Out Report</h4>
          </div>
          <div class="card-body">
            <script type="text/javascript">var printMsg = <?php echo json_encode($printMsg); ?>;</script>
            <table id="datatables" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%" style="width:100%">
              <thead>
                <tr>
                  <th>Sl</th>
                  <th>USN</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Mobile</th>
                  <th>Status</th>
                  <th>Entry</th>
                  <th>Exit</th>
                  <th>Action</th>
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
                    <?php if ($row['status'] === 'IN'): ?>
                      <td class="btn-success text-center">IN</td>
                    <?php else: ?>
                      <td class="btn-info text-center"><?php echo e($row['status']); ?></td>
                    <?php endif; ?>
                    <td><?php echo e($row['entry']); ?></td>
                    <td><?php echo e($row['exit']); ?></td>
                    <td>
                      <?php if ($row['status'] === 'IN'): ?>
                        <form method="POST" action="process/operations/process.php" style="display:inline;">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="sl" value="<?php echo (int)$row['sl']; ?>">
                          <input type="hidden" name="return_to" value="today.php">
                          <button type="submit" name="manualCheckout" class="btn btn-sm btn-warning">Check Out</button>
                        </form>
                      <?php else: ?>
                        <span class="text-muted">-</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th></th><th></th><th></th><th></th><th></th><th></th><th></th><th></th><th></th>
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
if (($_GET['msg'] ?? '') === 'checkout') {
    echo "<script>showNotification('top','right','Patron checked out successfully.', 'success');</script>";
}
require_once __DIR__ . '/template/footer.php';
?>
