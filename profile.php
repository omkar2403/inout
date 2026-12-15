<?php
session_start();
$title = "Profile";
$acc_code = "";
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
      <div class="col-md-6 ml-auto mr-auto">
        <div class="card">
          <div class="card-header card-header-rose card-header-icon">
            <div class="card-icon"><i class="material-icons">lock</i></div>
            <h4 class="card-title">Change Password</h4>
          </div>
          <div class="card-body">
            <p class="text-muted">Signed in as <strong><?php echo e($_SESSION['user_name'] ?? ''); ?></strong> (<?php echo e($_SESSION['user_role'] ?? ''); ?>)</p>
            <form method="POST" action="process/admin/usr_process.php">
              <?php echo csrf_field(); ?>
              <div class="form-group">
                <label class="bmd-label-floating">Current Password</label>
                <input type="password" name="current_password" class="form-control" required>
              </div>
              <div class="form-group">
                <label class="bmd-label-floating">New Password (min 6 chars)</label>
                <input type="password" name="new_password" class="form-control" minlength="6" required>
              </div>
              <div class="form-group">
                <label class="bmd-label-floating">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" minlength="6" required>
              </div>
              <button type="submit" name="changePassword" class="btn btn-success">Update Password</button>
              <a href="index.php" class="btn btn-default">Back</a>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- MAIN CONTENT ENDS -->
<?php
$msg = $_GET['msg'] ?? '';
if ($msg === '1') {
    echo "<script>showNotification('top','right','Password updated successfully.', 'success');</script>";
} elseif ($msg === '2') {
    echo "<script>showNotification('top','right','New passwords must match and be at least 6 characters.', 'warning');</script>";
} elseif ($msg === '3') {
    echo "<script>showNotification('top','right','Current password is incorrect.', 'danger');</script>";
}
require_once __DIR__ . '/template/footer.php';
?>
