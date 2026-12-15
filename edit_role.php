<?php
session_start();
$title = "Edit Role";
$acc_code = "A02";
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/functions/csrf.php';
require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';
?>
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-6 ml-auto mr-auto">
        <?php
        $editRoleId = filter_input(INPUT_GET, 'editrole', FILTER_VALIDATE_INT);
        if ($editRoleId) {
            $res = getDataById($conn, 'roles', $editRoleId);
            $row = $res->fetch_assoc();

            if (!$row) {
                echo "<div class='alert alert-danger'>Role not found.</div>";
            } else {
                $section = explode(';', $row['acc_code'] ?? '');
        ?>
          <div class="card">
            <div class="card-header card-header-rose card-header-icon">
              <div class="card-icon"><i class="material-icons">edit</i></div>
              <h4 class="card-title">Edit Role</h4>
            </div>
            <div class="card-body">
              <form name="form5" action="process/admin/usr_process.php" method="POST">
                <?php echo csrf_field(); ?>
                <div class="form-group bmd-form-group">
                  <label class="bmd-label-floating">Role Name</label>
                  <input type="text" class="form-control" name="role" value="<?php echo e($row['rname'] ?? ''); ?>" required autofocus maxlength="30">
                </div>
                <div class="form-group bmd-form-group">
                  <label class="bmd-label-floating">Description</label>
                  <textarea class="form-control" rows="3" required name="r_desc" maxlength="100"><?php echo e($row['rdesc'] ?? ''); ?></textarea>
                </div>

                <div class="row">
                  <div class="col-md-6 col-sm-12">
                    <h4>Permissions</h4>
                    <?php
                    $allPermissions = [
                        'S01' => 'Setup',
                        'A02' => 'User Management & Audit Log',
                        'R01' => 'Reports & Backup',
                        'N01' => 'Notices',
                        'U02' => "Gate Kiosk & Today's Entry",
                        'U03' => 'Entry Register',
                    ];
                    foreach ($allPermissions as $code => $label) {
                        $checked = in_array($code, $section, true) ? 'checked' : '';
                        echo "<div class='form-check'>
                                <label class='form-check-label'>
                                  <input class='form-check-input' type='checkbox' name='code[]' value='" . e($code) . "' {$checked}> " . e($label) . "
                                  <span class='form-check-sign'><span class='check'></span></span>
                                </label>
                              </div>";
                    }
                    ?>
                  </div>
                </div>

                <div class="row mt-3">
                  <div class="col-md-12">
                    <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                    <button class="btn btn-success" name="editRole" type="submit">Modify</button>
                    <a class="btn btn-danger" href="user_mgnt.php">Cancel</a>
                  </div>
                </div>
              </form>
            </div>
          </div>
        <?php
            }
        } else {
            echo "<div class='alert alert-warning'>Invalid Role ID.</div>";
        }
        ?>
      </div>
    </div>
  </div>
  <?php
  if (($_GET['msg'] ?? '') === '1') {
      echo "<script>showNotification('top', 'right', 'Please select at least one section', 'warning');</script>";
  }
  ?>
</div>
<!-- MAIN CONTENT ENDS -->
<?php
require_once __DIR__ . '/template/footer.php';
?>
