<?php
session_start();
$title = "Audit Log";
$acc_code = "A02";
$table = true;
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';

$logRes = $conn->query("SELECT * FROM `log` ORDER BY `id` DESC LIMIT 500");

// Basic health stats
$inoutCount = (int)$conn->query("SELECT COUNT(*) FROM `inout`")->fetch_row()[0];
$userCount  = (int)$conn->query("SELECT COUNT(*) FROM `users`")->fetch_row()[0];
$locCount   = (int)$conn->query("SELECT COUNT(*) FROM `loc`")->fetch_row()[0];
$kohaOk     = $koha->ping();
?>
<!-- MAIN CONTENT START -->
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-3">
        <div class="card card-stats">
          <div class="card-header card-header-info card-header-icon">
            <div class="card-icon"><i class="material-icons">storage</i></div>
            <p class="card-category">Total Entries</p>
            <h3 class="card-title"><?php echo $inoutCount; ?></h3>
          </div>
          <div class="card-footer"><div class="stats">inout table</div></div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card card-stats">
          <div class="card-header card-header-success card-header-icon">
            <div class="card-icon"><i class="material-icons">link</i></div>
            <p class="card-category">Koha DB</p>
            <h3 class="card-title"><?php echo $kohaOk ? 'OK' : 'ERR'; ?></h3>
          </div>
          <div class="card-footer"><div class="stats">koha_library connection</div></div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card card-stats">
          <div class="card-header card-header-rose card-header-icon">
            <div class="card-icon"><i class="material-icons">group</i></div>
            <p class="card-category">Users / Locations</p>
            <h3 class="card-title"><?php echo $userCount; ?> / <?php echo $locCount; ?></h3>
          </div>
          <div class="card-footer"><div class="stats">Active records</div></div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card card-stats">
          <div class="card-header card-header-warning card-header-icon">
            <div class="card-icon"><i class="material-icons">code</i></div>
            <p class="card-category">PHP Version</p>
            <h3 class="card-title"><?php echo e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION); ?></h3>
          </div>
          <div class="card-footer"><div class="stats"><?php echo e(PHP_VERSION); ?></div></div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-12">
        <div class="card">
          <div class="card-header card-header-info card-header-icon">
            <div class="card-icon"><i class="material-icons">history</i></div>
            <h4 class="card-title">Audit Log (Latest 500 Events)</h4>
          </div>
          <div class="card-body">
            <script>var printMsg = <?php echo json_encode('In Out Management System - Audit Log'); ?>;</script>
            <table id="datatables" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%">
              <thead>
                <tr><th>ID</th><th>Date</th><th>Time</th><th>Role</th><th>User ID</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php while ($row = $logRes->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td><?php echo e($row['date']); ?></td>
                    <td><?php echo e($row['time']); ?></td>
                    <td><?php echo e($row['usertype']); ?></td>
                    <td><?php echo e($row['userid']); ?></td>
                    <td><?php echo e($row['action']); ?></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
              <tfoot><tr><th></th><th></th><th></th><th></th><th></th><th></th></tr></tfoot>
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
