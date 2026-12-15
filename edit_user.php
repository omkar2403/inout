<?php
session_start();
$title = "Edit User";
$acc_code = "A02";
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
            <div class="card-icon"><i class="material-icons">edit</i></div>
            <h4 class="card-title">Edit User</h4>
          </div>
          <div class="card-body">
            <?php
            $editUserId = filter_input(INPUT_GET, 'edituser', FILTER_VALIDATE_INT);
            if ($editUserId) {
                $res = getDataById($conn, 'users', $editUserId);
                $row = $res->fetch_assoc();
                if ($row):
            ?>
              <form name="form4" action="process/admin/usr_process.php" method="POST">
                <?php echo csrf_field(); ?>
                <div class="form-group bmd-form-group">
                  <label class="bmd-label-floating">Username</label>
                  <input type="text" class="form-control" name="username" value="<?php echo e($row['username']); ?>" required maxlength="20">
                </div>
                <div class="form-group bmd-form-group">
                  <label class="bmd-label-floating">Full Name</label>
                  <input type="text" class="form-control" value="<?php echo e($row['fname']); ?>" name="fname" required maxlength="30">
                </div>
                <div class="form-group bmd-form-group">
                  <label class="bmd-label-floating">New Password (leave blank to keep current)</label>
                  <input type="password" class="form-control" name="pass" minlength="6">
                </div>
                <label class="bmd-label">Active</label>
                <div class="form-group bmd-form-group">
                  <div class="form-check">
                    <label class="form-check-label">
                      <input class="form-check-input" type="radio" name="active" value="1" <?php echo ((int)$row['active'] === 1) ? 'checked' : ''; ?>> Yes
                      <span class="circle"><span class="check"></span></span>
                    </label>
                  </div>
                  <div class="form-check">
                    <label class="form-check-label">
                      <input class="form-check-input" type="radio" name="active" value="0" <?php echo ((int)$row['active'] !== 1) ? 'checked' : ''; ?>> No
                      <span class="circle"><span class="check"></span></span>
                    </label>
                  </div>
                </div>
                <div class="form-group bmd-form-group">
                  <select class="selectpicker" data-style="select-with-transition" data-size="7" name="role" required>
                    <?php
                    $roles = getData($conn, 'roles');
                    while ($rname = $roles->fetch_assoc()) {
                        $sel = ((int)$rname['id'] === (int)$row['role']) ? 'selected' : '';
                        echo '<option value="' . (int)$rname['id'] . '" ' . $sel . '>' . e($rname['rname']) . '</option>';
                    }
                    ?>
                  </select>
                </div>
                <div class="row">
                  <div class="col-md-12">
                    <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                    <button class="btn btn-success" name="editUser" type="submit">Update</button>
                    <a class="btn btn-danger" href="user_mgnt.php">Cancel</a>
                  </div>
                </div>
              </form>
            <?php
                else:
                    echo "<p class='text-danger'>User not found.</p>";
                endif;
            } else {
                echo "<p class='text-danger'>Invalid user ID.</p>";
            }
            ?>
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
