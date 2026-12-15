<?php
session_start();
$title = "Backup";
$acc_code = "R01";
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';

$userName = $_SESSION['user_name'] ?? 'Guest';
?>
<!-- MAIN CONTENT START -->
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-12">
        Welcome <?php echo e($userName); ?>..
      </div>
    </div>

    <div class="row">
      <div class="col-md-3">
        <div class="card">
          <div class="card-header card-header-rose card-header-icon">
            <div class="card-icon"><i class="material-icons">cloud_download</i></div>
            <h4 class="card-title">Backup</h4>
          </div>
          <div class="card-body">
            <a href="process/admin/backup.php" class="btn btn-lg btn-success">Download SQL Backup</a>
          </div>
        </div>
      </div>

      <div class="col-md-9">
        <div class="card">
          <div class="card-header card-header-rose card-header-icon">
            <div class="card-icon"><i class="material-icons">history</i></div>
            <h4 class="card-title">Backup History</h4>
          </div>
          <div class="card-body">
            <table class="table table-striped table-hover">
              <thead>
                <tr>
                  <th>Sl No</th>
                  <th>Date</th>
                  <th>Time</th>
                  <th>User ID</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $res = getBackupData($conn, 'log', 10);
                $n = 1;
                while ($row = $res->fetch_assoc()) {
                    $date = date('d-M-Y', strtotime($row['date']));
                    echo '<tr>'
                        . '<td>' . $n . '</td>'
                        . '<td>' . e($date) . '</td>'
                        . '<td>' . e($row['time']) . '</td>'
                        . '<td>' . e($row['userid']) . '</td>'
                        . '<td>' . e($row['action']) . '</td>'
                        . '</tr>';
                    $n++;
                }
                ?>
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
require_once __DIR__ . '/template/footer.php';
?>
