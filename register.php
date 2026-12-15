<?php
session_start();
$title = "Entry Register";
$acc_code = "U03";
$table = true;
$skip_auto_datatable = true;
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';

$slib  = $_SESSION['loc'] ?? '';
$fdate = trim($_GET['fdate'] ?? '');
$tdate = trim($_GET['tdate'] ?? '');
$csvQuery = http_build_query(['fdate' => $fdate, 'tdate' => $tdate]);
?>
<!-- MAIN CONTENT START -->
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-12">
        <div class="card">
          <div class="card-header card-header-info card-header-icon">
            <div class="card-icon"><i class="material-icons">assignment</i></div>
            <h4 class="card-title">Entry Register <small class="text-muted">(<?php echo e($slib); ?> — Server-Side)</small></h4>
          </div>
          <div class="card-body">
            <form method="GET" action="register.php" class="form-inline mb-3">
              <label class="mr-2">From:</label>
              <input type="date" name="fdate" class="form-control mr-3" value="<?php echo e($fdate); ?>">
              <label class="mr-2">To:</label>
              <input type="date" name="tdate" class="form-control mr-3" value="<?php echo e($tdate); ?>">
              <button type="submit" class="btn btn-sm btn-info mr-2">Filter</button>
              <a href="register.php" class="btn btn-sm btn-default mr-2">Reset</a>
              <a href="api/export_csv.php?<?php echo e($csvQuery); ?>" class="btn btn-sm btn-success ml-auto">
                <i class="material-icons" style="font-size:16px;">download</i> Download CSV
              </a>
            </form>

            <table id="registerServerTable" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%" style="width:100%">
              <thead>
                <tr>
                  <th>Sl</th><th>USN</th><th>Name</th><th>Email</th><th>Mobile</th><th>Date</th><th>Entry</th><th>Exit</th>
                </tr>
              </thead>
              <tbody></tbody>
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
<script>
  $(document).ready(function() {
    $('#registerServerTable').DataTable({
      processing: true,
      serverSide: true,
      responsive: true,
      order: [[0, 'desc']],
      lengthMenu: [[25, 50, 100, 250], [25, 50, 100, 250]],
      ajax: {
        url: 'api/register_data.php',
        type: 'GET',
        data: function(d) {
          d.fdate = <?php echo json_encode($fdate); ?>;
          d.tdate = <?php echo json_encode($tdate); ?>;
        }
      },
      language: {
        search: "_INPUT_",
        searchPlaceholder: "Search card, name, email, phone..."
      }
    });
  });
</script>
