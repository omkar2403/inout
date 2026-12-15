<?php
session_start();
$title = "Reports";
$acc_code = "R01";
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/functions/csrf.php';

// Process Master location switcher BEFORE sending any HTML output
if (isset($_POST['slib']) && ($_SESSION['id'] ?? '') === 'Master') {
    require_csrf();
    $selectedLoc = trim($_POST['slib']);
    if ($selectedLoc === 'Master') {
        $_SESSION['loc'] = 'Master';
    } else {
        $chk = $conn->prepare("SELECT `loc` FROM `loc` WHERE `loc` = ? LIMIT 1");
        $chk->bind_param("s", $selectedLoc);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $_SESSION['loc'] = $selectedLoc;
        }
    }
    header('Location: reports.php');
    exit();
}

$slib = $_SESSION['loc'] ?? '';

require_once __DIR__ . '/template/header.php';
require_once __DIR__ . '/template/sidebar.php';
?>
<!-- MAIN CONTENT START -->
<div class="content" style="min-height: calc(100vh - 160px);">
  <div class="container-fluid">
    <div class="row">
      <?php if (($_SESSION['id'] ?? '') === 'Master'): ?>
        <div class="col-md-3">
          <div class="card">
            <div class="card-header card-header-icon card-header-rose">
              <div class="card-icon"><i class="material-icons">map</i></div>
              <h4 class="card-title">Location</h4>
            </div>
            <div class="card-body">
              <form action="reports.php" method="POST" name="locSwitch">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                  <select name="slib" class="selectpicker" data-style="select-with-transition" title="<?php echo e($slib); ?>" onchange="this.form.submit();">
                    <option value="Master" <?php echo ($slib === 'Master') ? 'selected' : ''; ?>>Master (All Locations)</option>
                    <?php
                    $res = $conn->query("SELECT `loc` FROM `loc` ORDER BY `loc` ASC");
                    while ($row = $res->fetch_row()) {
                        $val = e($row[0]);
                        $sel = ($slib === $row[0]) ? 'selected' : '';
                        echo "<option value=\"{$val}\" {$sel}>{$val}</option>";
                    }
                    ?>
                  </select>
                </div>
              </form>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="col-md-3">
        <div class="card">
          <div class="card-header card-header-icon card-header-rose">
            <div class="card-icon"><i class="material-icons">calendar_today</i></div>
            <h4 class="card-title">Datewise Reports</h4>
          </div>
          <div class="card-body">
            <form action="report.php" method="POST" name="rep1">
              <?php echo csrf_field(); ?>
              <div class="form-group">
                <input type="text" class="form-control datepicker" placeholder="Date From" name="fdate" required>
              </div>
              <div class="form-group">
                <input type="text" name="tdate" placeholder="Date To" class="form-control datepicker" required>
              </div>
              <div class="form-group">
                <input type="text" class="form-control timepicker" placeholder="Time From" name="ftime">
              </div>
              <div class="form-group">
                <input type="text" name="ttime" class="form-control timepicker" placeholder="Time To">
              </div>
              <input type="submit" value="Submit" name="datewiseRep" class="btn btn-success">
              <input type="reset" value="Clear" class="btn btn-warning">
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card">
          <div class="card-header card-header-icon card-header-rose">
            <div class="card-icon"><i class="material-icons">perm_identity</i></div>
            <h4 class="card-title">Studentwise Reports</h4>
          </div>
          <div class="card-body">
            <form action="report.php" method="POST" name="rep2">
              <?php echo csrf_field(); ?>
              <div class="form-group">
                <input type="text" class="form-control" placeholder="USN" name="usn" required>
              </div>
              <div class="form-group">
                <input type="text" class="form-control datepicker" placeholder="Date From" name="fdate" required>
              </div>
              <div class="form-group">
                <input type="text" name="tdate" placeholder="Date To" class="form-control datepicker" required>
              </div>
              <div class="form-check">
                <label class="form-check-label">
                  <input class="form-check-input" type="radio" name="rtype" checked value="Short"> Short Report
                  <span class="form-check-sign"><span class="check"></span></span>
                </label>
              </div>
              <div class="form-check">
                <label class="form-check-label">
                  <input class="form-check-input" type="radio" name="rtype" value="Detail"> Detailed Report
                  <span class="form-check-sign"><span class="check"></span></span>
                </label>
              </div>
              <input type="submit" value="Submit" name="studentRep" class="btn btn-success mt-2">
              <input type="reset" value="Clear" class="btn btn-warning mt-2">
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card">
          <div class="card-header card-header-icon card-header-rose">
            <div class="card-icon"><i class="material-icons">list</i></div>
            <h4 class="card-title">Statistical Reports</h4>
          </div>
          <div class="card-body">
            <form action="report.php" method="POST" name="rep3">
              <?php echo csrf_field(); ?>
              <div class="form-group">
                <input type="text" class="form-control datepicker" placeholder="Date From" name="fdate" required>
              </div>
              <div class="form-group">
                <input type="text" name="tdate" placeholder="Date To" class="form-control datepicker" required>
              </div>
              <input type="submit" value="Submit" name="statRep" class="btn btn-success">
              <input type="reset" value="Clear" class="btn btn-warning">
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-4">
        <div class="card">
          <div class="card-header card-header-icon card-header-info">
            <div class="card-icon"><i class="material-icons">pie_chart</i></div>
            <h4 class="card-title">Category &amp; Branch Summary</h4>
          </div>
          <div class="card-body">
            <form action="report.php" method="POST">
              <?php echo csrf_field(); ?>
              <div class="form-group"><input type="text" class="form-control datepicker" placeholder="Date From" name="fdate" required></div>
              <div class="form-group"><input type="text" class="form-control datepicker" placeholder="Date To" name="tdate" required></div>
              <input type="submit" value="Generate" name="catBranchRep" class="btn btn-info">
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card">
          <div class="card-header card-header-icon card-header-success">
            <div class="card-icon"><i class="material-icons">grid_on</i></div>
            <h4 class="card-title">Peak Hours Heatmap</h4>
          </div>
          <div class="card-body">
            <form action="report.php" method="POST">
              <?php echo csrf_field(); ?>
              <div class="form-group"><input type="text" class="form-control datepicker" placeholder="Date From" name="fdate" required></div>
              <div class="form-group"><input type="text" class="form-control datepicker" placeholder="Date To" name="tdate" required></div>
              <input type="submit" value="Generate" name="heatmapRep" class="btn btn-success">
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card">
          <div class="card-header card-header-icon card-header-warning">
            <div class="card-icon"><i class="material-icons">schedule</i></div>
            <h4 class="card-title">Overstay Report</h4>
          </div>
          <div class="card-body">
            <form action="report.php" method="POST">
              <?php echo csrf_field(); ?>
              <div class="form-group"><input type="text" class="form-control datepicker" placeholder="Date From" name="fdate" required></div>
              <div class="form-group"><input type="text" class="form-control datepicker" placeholder="Date To" name="tdate" required></div>
              <div class="form-group"><input type="number" min="1" max="24" class="form-control" name="min_hours" value="4" placeholder="Min Hours"></div>
              <input type="submit" value="Generate" name="overstayRep" class="btn btn-warning">
            </form>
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
