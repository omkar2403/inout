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
$statusFilter = strtoupper(trim($_GET['status'] ?? 'ALL'));
if (!in_array($statusFilter, ['ALL', 'IN', 'OUT'], true)) {
    $statusFilter = 'ALL';
}

$displayDate = date('d-m-Y');
$queryDate   = date('Y-m-d');
$printMsg    = ($_SESSION['lib'] ?? 'Library') . " Today ($displayDate) Inout System Data";

if ($slib === 'Master') {
    if ($statusFilter === 'ALL') {
        $stmt = $conn->prepare("SELECT * FROM `inout` WHERE `date` = ? ORDER BY `sl` DESC");
        $stmt->bind_param("s", $queryDate);
    } else {
        $stmt = $conn->prepare("SELECT * FROM `inout` WHERE `date` = ? AND `status` = ? ORDER BY `sl` DESC");
        $stmt->bind_param("ss", $queryDate, $statusFilter);
    }
} else {
    if ($statusFilter === 'ALL') {
        $stmt = $conn->prepare("SELECT * FROM `inout` WHERE `date` = ? AND `loc` = ? ORDER BY `sl` DESC");
        $stmt->bind_param("ss", $queryDate, $slib);
    } else {
        $stmt = $conn->prepare("SELECT * FROM `inout` WHERE `date` = ? AND `loc` = ? AND `status` = ? ORDER BY `sl` DESC");
        $stmt->bind_param("sss", $queryDate, $slib, $statusFilter);
    }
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
            <div class="card-icon"><i class="material-icons">assignment</i></div>
            <h4 class="card-title">Today's In Out Report</h4>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <a href="today.php?status=ALL" class="btn btn-sm filter-chip <?php echo $statusFilter === 'ALL' ? 'btn-info active' : 'btn-default'; ?>">All</a>
              <a href="today.php?status=IN" class="btn btn-sm filter-chip <?php echo $statusFilter === 'IN' ? 'btn-success active' : 'btn-default'; ?>">Currently IN</a>
              <a href="today.php?status=OUT" class="btn btn-sm filter-chip <?php echo $statusFilter === 'OUT' ? 'btn-rose active' : 'btn-default'; ?>">Checked OUT</a>
              <a href="muster.php" target="_blank" class="btn btn-sm btn-warning pull-right float-right"><i class="material-icons" style="font-size:16px;">print</i> Muster List</a>
            </div>

            <script type="text/javascript">var printMsg = <?php echo json_encode($printMsg); ?>;</script>
            <table id="datatables" class="table table-striped table-no-bordered table-hover" cellspacing="0" width="100%" style="width:100%">
              <thead>
                <tr>
                  <th>Sl</th><th>USN</th><th>Name</th><th>Email</th><th>Mobile</th><th>Status</th><th>Entry</th><th>Exit</th><th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo (int)$row['sl']; ?></td>
                    <td>
                      <a href="#" class="patron-history-link" data-card="<?php echo e($row['cardnumber']); ?>">
                        <?php echo e($row['cardnumber']); ?>
                      </a>
                    </td>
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
                        <form method="POST" action="process/operations/process.php" style="display:inline;">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="sl" value="<?php echo (int)$row['sl']; ?>">
                          <input type="hidden" name="return_to" value="today.php">
                          <button type="submit" name="undoCheckout" class="btn btn-sm btn-default">Undo</button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
              <tfoot>
                <tr><th></th><th></th><th></th><th></th><th></th><th></th><th></th><th></th><th></th></tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Patron History Modal -->
<div class="modal fade" id="patronHistoryModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Recent Visits: <span id="phCard"></span></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body" id="phBody">Loading...</div>
    </div>
  </div>
</div>
<!-- MAIN CONTENT ENDS -->
<?php
$msg = $_GET['msg'] ?? '';
if ($msg === 'checkout') {
    $slUndo = (int)($_GET['sl'] ?? 0);
    echo "<script>showNotification('top','right','Patron checked out successfully.', 'success');</script>";
    if ($slUndo > 0) {
        echo '<div class="alert alert-warning d-flex justify-content-between align-items-center" style="position:fixed;bottom:20px;right:20px;z-index:9999;min-width:260px;">'
            . '<span>Entry #' . $slUndo . ' checked out.</span>'
            . '<form method="POST" action="process/operations/process.php" style="margin:0 0 0 12px;">'
            . csrf_field()
            . '<input type="hidden" name="sl" value="' . $slUndo . '">'
            . '<input type="hidden" name="return_to" value="today.php">'
            . '<button type="submit" name="undoCheckout" class="btn btn-sm btn-dark">Undo</button>'
            . '</form></div>';
    }
} elseif ($msg === 'undocheckout') {
    echo "<script>showNotification('top','right','Check-out undone. Patron is back IN.', 'info');</script>";
}
require_once __DIR__ . '/template/footer.php';
?>
<script>
  $(document).on('click', '.patron-history-link', function(e) {
    e.preventDefault();
    var card = $(this).data('card');
    $('#phCard').text(card);
    $('#phBody').html('<p class="text-muted">Loading...</p>');
    $('#patronHistoryModal').modal('show');
    fetch('api/patron_history.php?card=' + encodeURIComponent(card), { credentials: 'same-origin' })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (!data.rows || !data.rows.length) {
          $('#phBody').html('<p class="text-muted">No visits found.</p>');
          return;
        }
        var html = '<table class="table table-sm table-striped"><thead><tr><th>Date</th><th>Location</th><th>Entry</th><th>Exit</th><th>Duration</th><th>Status</th></tr></thead><tbody>';
        data.rows.forEach(function(row) {
          html += '<tr><td>' + row.date + '</td><td>' + row.loc + '</td><td>' + row.entry + '</td><td>' + row.exit + '</td><td>' + (row.duration || '-') + '</td><td>' + row.status + '</td></tr>';
        });
        html += '</tbody></table>';
        $('#phBody').html(html);
      })
      .catch(function() {
        $('#phBody').html('<p class="text-danger">Failed to load patron history.</p>');
      });
  });
</script>
