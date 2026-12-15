<?php
session_start();
$title = "User Management";
$acc_code = "A02";
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/functions/csrf.php';
require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';

// Preload role map to avoid N+1 queries
$roleMap = [];
$rolesRes = getData($conn, 'roles');
while ($r = $rolesRes->fetch_assoc()) {
    $roleMap[(int)$r['id']] = $r;
}
?>
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <div class="col-lg-2 col-md-2">
        <ul class="nav nav-pills nav-pills-rose nav-pills-icons flex-column" role="tablist">
          <li class="nav-item">
            <a class="nav-link active show" data-toggle="tab" href="#usr1" role="tablist">
              <i class="material-icons">face</i> Users
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#usr2" role="tablist">
              <i class="material-icons">schedule</i> Roles
            </a>
          </li>
        </ul>
      </div>

      <div class="col-md-10">
        <div class="tab-content">
          <div class="tab-pane active show" id="usr1">
            <div class="row">
              <div class="col-md-8 col-sm-12">
                <div class="card">
                  <div class="card-header card-header-rose card-header-icon">
                    <div class="card-icon"><i class="material-icons">assignment</i></div>
                    <h4 class="card-title">User List</h4>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table class="table">
                        <thead>
                          <tr>
                            <th class="text-center">ID</th>
                            <th>Username</th>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Active</th>
                            <th>Last Login</th>
                            <th class="text-center">Actions</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php
                          $usersRes = getusers($conn);
                          while ($user = $usersRes->fetch_assoc()):
                              $uid = (int)$user['id'];
                              $rName = $roleMap[(int)$user['role']]['rname'] ?? 'Unknown';
                          ?>
                            <tr>
                              <td class="text-center"><?php echo $uid; ?></td>
                              <td><?php echo e($user['username']); ?></td>
                              <td><?php echo e($user['fname']); ?></td>
                              <td><?php echo e($rName); ?></td>
                              <td><?php echo ((int)$user['active'] === 1) ? 'Yes' : 'No'; ?></td>
                              <td><small><?php echo e($user['llogin']); ?></small></td>
                              <td class="text-center td-actions" style="white-space:nowrap;">
                                <a rel="tooltip" href="edit_user.php?edituser=<?php echo $uid; ?>" class="btn btn-success btn-link" title="Edit">
                                  <i class="material-icons">edit</i>
                                </a>
                                <?php if ($uid > 3): ?>
                                  <form method="POST" action="process/admin/usr_process.php" style="display:inline;" data-confirm-title="Delete User?" data-confirm-text="This user account will be removed." data-confirm-btn="Delete">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?php echo $uid; ?>">
                                    <button type="submit" name="deluser" class="btn btn-danger btn-link" title="Delete">
                                      <i class="material-icons">close</i>
                                    </button>
                                  </form>
                                <?php endif; ?>
                              </td>
                            </tr>
                          <?php endwhile; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-md-4 col-sm-12">
                <div class="card">
                  <div class="card-header card-header-rose card-header-icon">
                    <div class="card-icon"><i class="material-icons">face</i></div>
                    <h4 class="card-title">Add User</h4>
                  </div>
                  <div class="card-body">
                    <form name="form4" action="process/admin/usr_process.php" method="POST">
                      <?php echo csrf_field(); ?>
                      <div class="form-group bmd-form-group">
                        <label class="bmd-label-floating">Username</label>
                        <input type="text" class="form-control" name="username" required maxlength="20">
                      </div>
                      <div class="form-group bmd-form-group">
                        <label class="bmd-label-floating">Full Name</label>
                        <input type="text" class="form-control" required name="fname" maxlength="30">
                      </div>
                      <div class="form-group bmd-form-group">
                        <label class="bmd-label-floating">Password</label>
                        <input type="password" class="form-control" required name="password" minlength="6">
                      </div>
                      <div class="form-group bmd-form-group">
                        <select class="selectpicker" data-style="select-with-transition" title="Choose Role" data-size="7" required name="role">
                          <?php foreach ($roleMap as $rId => $rInfo): ?>
                            <option value="<?php echo $rId; ?>"><?php echo e($rInfo['rname']); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="row">
                        <div class="col-md-12">
                          <button class="btn btn-success" name="addUser" type="submit">Add</button>
                          <button class="btn btn-danger" type="reset">Clear</button>
                        </div>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="tab-pane" id="usr2">
            <div class="row">
              <div class="col-md-12">
                <div class="card">
                  <div class="card-header card-header-rose card-header-icon">
                    <div class="card-icon"><i class="material-icons">assignment</i></div>
                    <h4 class="card-title">Roles</h4>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table class="table">
                        <thead>
                          <tr>
                            <th class="text-center">ID</th>
                            <th>Role</th>
                            <th>Description</th>
                            <th>Permissions</th>
                            <th class="text-center">Actions</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($roleMap as $rId => $role): ?>
                            <tr>
                              <td class="text-center"><?php echo $rId; ?></td>
                              <td><?php echo e($role['rname']); ?></td>
                              <td><?php echo e($role['rdesc']); ?></td>
                              <td><small><?php echo e($role['acc_code']); ?></small></td>
                              <td class="text-center td-actions" style="white-space:nowrap;">
                                <a rel="tooltip" href="edit_role.php?editrole=<?php echo $rId; ?>" class="btn btn-success btn-link" title="Edit">
                                  <i class="material-icons">edit</i>
                                </a>
                                <?php if ($rId > 3): ?>
                                  <form method="POST" action="process/admin/usr_process.php" style="display:inline;" data-confirm-title="Delete Role?" data-confirm-text="This role will be removed." data-confirm-btn="Delete">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?php echo $rId; ?>">
                                    <button type="submit" name="delrole" class="btn btn-danger btn-link" title="Delete">
                                      <i class="material-icons">close</i>
                                    </button>
                                  </form>
                                <?php endif; ?>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php
  $msgs = [
      '1' => ['Please select at least one section!', 'warning'],
      '2' => ['Role Added Successfully', 'success'],
      '3' => ['Role Deleted Successfully', 'danger'],
      '4' => ['Role Updated Successfully', 'info'],
      '5' => ['User Added Successfully', 'success'],
      '6' => ['User Updated Successfully', 'info'],
      '7' => ['User Deleted Successfully', 'danger'],
      '8' => ['Duplicate Username!', 'warning'],
      '9' => ['Duplicate Role Name!', 'warning'],
  ];
  $msgKey = $_GET['msg'] ?? '';
  if (isset($msgs[$msgKey])) {
      echo "<script type='text/javascript'>showNotification('top','right'," . json_encode($msgs[$msgKey][0]) . ", " . json_encode($msgs[$msgKey][1]) . ");</script>";
  }
  ?>
</div>
<!-- MAIN CONTENT ENDS -->
<?php
require_once __DIR__ . '/template/footer.php';
?>
