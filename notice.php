<?php
session_start();
$title = "Notice";
$acc_code = "N01";
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/functions/csrf.php';
require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';
?>
<!-- MAIN CONTENT START -->
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-4">
        <div class="card">
          <div class="card-header card-header-icon card-header-rose">
            <div class="card-icon">
              <i class="material-icons">speaker_notes</i>
            </div>
            <h4 class="card-title">Notice Setup - <small class="category">In Out System</small></h4>
          </div>
          <div class="card-body">
            <form action="process/operations/process.php" method="POST" name="news">
              <?php echo csrf_field(); ?>
              <div class="row">
                <div class="col-md-12">
                  <div class="form-group">
                    <label class="bmd-label-floating">Notice Title</label>
                    <input type="text" class="form-control" maxlength="50" autofocus name="nhead" required>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-12">
                  <div class="form-group">
                    <label class="bmd-label-floating">Notice Body</label>
                    <textarea rows="10" name="nbody" maxlength="570" class="form-control" required></textarea>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-12">
                  <div class="form-group">
                    <label class="bmd-label-floating">Notice Footer</label>
                    <input type="text" class="form-control" maxlength="50" name="nfoot">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-12">
                  <div class="form-group">
                    <select name="loc" data-style="btn btn-outline" class="col-md-12 selectpicker form-control" title="Select Location" required>
                      <option value="ALL">All Locations</option>
                      <?php
                      $result = getData($conn, 'loc');
                      while ($row = $result->fetch_assoc()) {
                          $locVal = e($row['loc']);
                          echo "<option value=\"{$locVal}\">{$locVal}</option>";
                      }
                      ?>
                    </select>
                  </div>
                </div>
              </div>
              <input type="submit" value="Submit" name="addnews" class="btn btn-success">
              <input type="reset" value="Clear" class="btn btn-warning">
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-8">
        <div class="card">
          <div class="card-header">
            <h4 class="card-title">Notices</h4>
          </div>
          <div class="card-body chat">
            <div class="chatbox">
              <?php
              $note = getNews($conn, 20);
              while ($row = $note->fetch_assoc()):
              ?>
                <div class="chat_container <?php echo ($row['status'] === 'Yes') ? 'chat_darker' : ''; ?>">
                  <p class="chat_p">
                    <b style="font-size: 16px;"><?php echo e($row['nhead']); ?></b><br>
                    <?php echo nl2br(e($row['nbody'])); ?><br>
                    <b style="font-size: 16px;"><?php echo e($row['nfoot']); ?></b>
                  </p>
                  <small>
                    Published On: <?php echo e($row['edate']); ?> |
                    Location: <?php echo e($row['loc'] === 'ALL' ? 'All Locations' : $row['loc']); ?>
                  </small>
                  <span class="chat_time-right">
                    <form method="POST" action="process/operations/process.php" style="display:inline;">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="nid" value="<?php echo (int)$row['id']; ?>">
                      <input type="hidden" name="status" value="<?php echo e($row['status']); ?>">
                      <input type="hidden" name="loc" value="<?php echo e($row['loc']); ?>">
                      <button type="submit" name="toggleNotice" class="btn btn-sm <?php echo ($row['status'] === 'Yes') ? 'btn-success' : 'btn-info'; ?>">
                        Active: <?php echo e($row['status']); ?>
                      </button>
                    </form>
                    <form method="POST" action="process/operations/process.php" style="display:inline;" data-confirm-title="Delete Notice?" data-confirm-text="This notice will be permanently removed." data-confirm-btn="Delete">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="nid" value="<?php echo (int)$row['id']; ?>">
                      <button type="submit" name="deleteNotice" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                  </span>
                </div>
              <?php endwhile; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- MAIN CONTENT ENDS -->
<?php
$msg = $_GET['msg'] ?? null;
if ($msg === '1') {
    echo "<script type='text/javascript'>showNotification('top','right','Notice Added and Activated', 'success');</script>";
} elseif ($msg === '2') {
    echo "<script type='text/javascript'>showNotification('top','right','Status Updated', 'success');</script>";
} elseif ($msg === '3') {
    echo "<script type='text/javascript'>showNotification('top','right','Notice Deleted', 'warning');</script>";
}
require_once __DIR__ . '/template/footer.php';
?>
