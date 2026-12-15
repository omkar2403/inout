<?php
session_start();
$title = "Setup";
$acc_code = "S01";
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/functions/csrf.php';
require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';

$res = setupStats($conn);
?>
<!-- MAIN CONTENT START -->
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-6">
        <div class="card">
          <div class="card-header card-header-icon card-header-rose">
            <div class="card-icon"><i class="material-icons">perm_identity</i></div>
            <h4 class="card-title">Basic Setup - <small class="category">In Out System</small></h4>
          </div>
          <div class="card-body">
            <form action="process/operations/process.php" method="POST" name="basic">
              <?php echo csrf_field(); ?>
              <div class="form-group">
                <label class="bmd-label-floating">College / Library Name</label>
                <input type="text" class="form-control" autofocus value="<?php echo e($res[0]); ?>" name="cname" required>
              </div>
              <div class="form-group">
                <label class="bmd-label-floating">Library Closing Time (HH:MM:SS) (24-Hours Format)</label>
                <input type="text" name="libtime" class="form-control" value="<?php echo e($res[1]); ?>" required>
              </div>
              <div class="form-group">
                <label class="bmd-label-floating">What do you call your University Number?</label>
                <input type="text" name="noname" class="form-control" value="<?php echo e($res[2]); ?>" required>
              </div>
              <div class="form-group">
                <label class="bmd-label-floating">Session Timeout (seconds, min 300)</label>
                <input type="number" min="300" name="sessiontime" class="form-control" value="<?php echo e($res[5]); ?>">
              </div>
              <input type="submit" value="Submit" name="basic" class="btn btn-success">
              <input type="reset" value="Clear" class="btn btn-warning">
            </form>
          </div>
        </div>

        <div class="card">
          <div class="card-header card-header-icon card-header-primary">
            <div class="card-icon"><i class="material-icons">done_outline</i></div>
            <h4 class="card-title">Add Location - <small class="category">In Out System</small></h4>
          </div>
          <div class="card-body">
            <form action="process/operations/process.php" method="POST" name="loc">
              <?php echo csrf_field(); ?>
              <div class="form-group">
                <label class="bmd-label-floating">New Location Name</label>
                <input type="text" class="form-control" name="loc" required>
              </div>
              <input type="submit" value="Submit" name="location" class="btn btn-success">
              <input type="reset" value="Clear" class="btn btn-warning">
            </form>
          </div>
        </div>

        <div class="card">
          <div class="card-header card-header-icon card-header-info">
            <div class="card-icon"><i class="material-icons">notes</i></div>
            <h4 class="card-title">Setup - <small class="category">Main Screen</small></h4>
          </div>
          <div class="card-body">
            <?php
            $activeNoticeCnt = (int)$conn->query("SELECT COUNT(*) FROM `news` WHERE `status` = 'Yes'")->fetch_row()[0];
            if ($activeNoticeCnt > 0):
            ?>
              <div class="alert alert-info py-2" style="font-size:13px;">
                <strong>Note:</strong> <?php echo $activeNoticeCnt; ?> active notice(s) exist in <a href="notice.php" style="color:#fff;text-decoration:underline;">Notices</a>. Active notices temporarily replace Clock / New Arrivals / Quotes on the kiosk screen.
              </div>
            <?php endif; ?>
            <form action="process/operations/process.php" method="POST" name="updateDash">
              <?php echo csrf_field(); ?>
              <div class="row">
                <div class="col-md-6 checkbox-radios">
                  <div class="form-check">
                    <label class="form-check-label">
                      <input class="form-check-input" type="radio" name="activedash" value="clock" <?php echo ($res[4] === 'clock') ? 'checked' : ''; ?>> Clock
                      <span class="circle"><span class="check"></span></span>
                    </label>
                  </div>
                  <div class="form-check">
                    <label class="form-check-label">
                      <input class="form-check-input" type="radio" name="activedash" value="newarrivals" <?php echo ($res[4] === 'newarrivals') ? 'checked' : ''; ?>> New Arrivals
                      <span class="circle"><span class="check"></span></span>
                    </label>
                  </div>
                  <div class="form-check">
                    <label class="form-check-label">
                      <input class="form-check-input" type="radio" name="activedash" value="quote" <?php echo ($res[4] === 'quote') ? 'checked' : ''; ?>> Quotes
                      <span class="circle"><span class="check"></span></span>
                    </label>
                  </div>
                </div>
                <div class="col-md-6 checkbox-radios">
                  <div class="form-check">
                    <label class="form-check-label">
                      <input class="form-check-input" type="radio" name="banner" value="name" <?php echo ($res[3] === 'false') ? 'checked' : ''; ?>> Display Name
                      <span class="circle"><span class="check"></span></span>
                    </label>
                  </div>
                  <div class="form-check">
                    <label class="form-check-label">
                      <input class="form-check-input" type="radio" name="banner" value="banner" <?php echo ($res[3] === 'true') ? 'checked' : ''; ?>> Display Banner
                      <span class="circle"><span class="check"></span></span>
                    </label>
                  </div>
                </div>
              </div>
              <input type="submit" value="Submit" name="updateDash" class="btn btn-success">
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="card">
          <div class="card-header card-header-icon card-header-success">
            <div class="card-icon"><i class="material-icons">view_headline</i></div>
            <h4 class="card-title">Information - <small class="category">In Out System</small></h4>
          </div>
          <div class="card-body">
            <h5>College / Library Name</h5>
            <p class="h4"><?php echo e($res[0]); ?></p>
            <h5>Library Closing Time</h5>
            <p class="h4"><?php echo e($res[1]); ?></p>
            <h5>University Number Label</h5>
            <p class="h4"><?php echo e($res[2]); ?></p>
            <h5>Session Timeout</h5>
            <p class="h4"><?php echo e($res[5]); ?> seconds</p>
          </div>
        </div>

        <div class="card">
          <div class="card-header card-header-icon card-header-warning">
            <div class="card-icon"><i class="material-icons">image</i></div>
            <h4 class="card-title">Upload Banner (PNG, max 2MB)</h4>
          </div>
          <div class="card-body">
            <?php if (is_file(__DIR__ . '/assets/img/banner.png')): ?>
              <div class="mb-3">
                <small class="text-muted d-block mb-1">Current Banner Preview:</small>
                <img src="assets/img/banner.png?t=<?php echo (int)filemtime(__DIR__ . '/assets/img/banner.png'); ?>" alt="Current Banner" style="max-width:100%; height:auto; border-radius:4px; border:1px solid #ddd;">
              </div>
            <?php endif; ?>
            <form action="process/operations/process.php" method="POST" enctype="multipart/form-data">
              <?php echo csrf_field(); ?>
              <div class="mb-3">
                <label class="btn btn-outline-primary btn-sm mb-0" style="cursor:pointer;">
                  <i class="material-icons" style="font-size:16px;vertical-align:middle;">folder_open</i> Choose PNG File
                  <input type="file" name="banner_file" id="bannerFileInput" accept="image/png" required style="display:none;" onchange="document.getElementById('bannerFileName').textContent = this.files[0] ? this.files[0].name : 'No file selected';">
                </label>
                <span id="bannerFileName" class="text-muted ml-2" style="font-size:13px;">No file selected</span>
              </div>
              <button type="submit" name="uploadBanner" class="btn btn-info">Upload Banner</button>
            </form>
          </div>
        </div>

        <div class="card">
          <div class="card-header card-header-icon card-header-success">
            <div class="card-icon"><i class="material-icons">map</i></div>
            <h4 class="card-title">Locations &amp; Capacity</h4>
          </div>
          <div class="card-body">
            <table class="table table-sm">
              <thead><tr><th>Location</th><th>Max Capacity</th><th>Save</th></tr></thead>
              <tbody>
                <?php
                $locRes = $conn->query("SELECT `id`, `loc`, COALESCE(`max_capacity`, 100) AS cap FROM `loc` ORDER BY `loc` ASC");
                while ($locRow = $locRes->fetch_assoc()):
                ?>
                  <tr>
                    <td><?php echo e($locRow['loc']); ?></td>
                    <td>
                      <form action="process/operations/process.php" method="POST" class="form-inline" style="gap:6px;">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="loc_id" value="<?php echo (int)$locRow['id']; ?>">
                        <input type="number" min="1" name="max_capacity" value="<?php echo (int)$locRow['cap']; ?>" class="form-control form-control-sm" style="width:85px;">
                    </td>
                    <td>
                        <button type="submit" name="updateCapacity" class="btn btn-sm btn-success">Update</button>
                      </form>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
            <small class="text-muted">Public JSON feed: <a href="api/occupancy.php" target="_blank">api/occupancy.php</a></small>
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
    echo "<script type='text/javascript'>showNotification('top','right','Basic Information Updated Successfully', 'success');</script>";
} elseif ($msg === '2') {
    echo "<script type='text/javascript'>showNotification('top','right','Location Added Successfully', 'success');</script>";
} elseif ($msg === '3') {
    echo "<script type='text/javascript'>showNotification('top','right','Banner Uploaded Successfully', 'success');</script>";
} elseif ($msg === '4') {
    echo "<script type='text/javascript'>showNotification('top','right','Invalid banner file (PNG, max 2MB required)', 'danger');</script>";
}
require_once __DIR__ . '/template/footer.php';
?>
