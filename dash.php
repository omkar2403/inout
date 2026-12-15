<?php
$skip_timeout = true;
$title = "Gate Register";
$acc_code = "U02";
require_once __DIR__ . '/functions/access.php';
require_once __DIR__ . '/functions/dbconn.php';
require_once __DIR__ . '/functions/dbfunc.php';
require_once __DIR__ . '/functions/general.php';
require_once __DIR__ . '/process/operations/main.php';
require_once __DIR__ . '/process/operations/stats.php';

$loc = $_SESSION['loc'] ?? '';

// Always load latest setup values so Setup changes take effect immediately
$liveSetup = setupStats($conn);
$_SESSION['lib']        = $liveSetup[0];
$_SESSION['libtime']    = $liveSetup[1];
$_SESSION['noname']     = $liveSetup[2];
$_SESSION['banner']     = $liveSetup[3];
$_SESSION['activedash'] = $liveSetup[4];

$bannerMode = ($liveSetup[3] === 'true');
$activedash = $liveSetup[4];

$clock        = ($activedash === 'clock');
$quote        = ($activedash === 'quote');
$new_arrivals = ($activedash === 'newarrivals');

$data = checknews($conn, $loc);
if ($data) {
    $news         = true;
    $new_arrivals = false;
    $quote        = false;
    $clock        = false;
} else {
    $news = false;
}

$img_flag = !empty($e_img);

$todayKey = date('Y-m-d');
if (!empty($_SESSION['daily_quote']) && ($_SESSION['daily_quote_date'] ?? '') === $todayKey) {
    $onequote = $_SESSION['daily_quote'];
} else {
    $onequote = ['content' => 'Reading is to the mind what exercise is to the body.', 'author' => 'Joseph Addison'];
    $quotePath = __DIR__ . '/assets/quotes.json';
    if (is_file($quotePath)) {
        $quotes = json_decode((string)file_get_contents($quotePath), true);
        if (is_array($quotes) && count($quotes) > 0) {
            $onequote = $quotes[random_int(0, count($quotes) - 1)];
        }
    }
    $_SESSION['daily_quote'] = $onequote;
    $_SESSION['daily_quote_date'] = $todayKey;
}

require_once __DIR__ . '/template/header.php';
?>
<body style="background-color: #F1EADE;">
<!-- MAIN CONTENT START -->
<div class="content" style="min-height: calc(100vh - 90px);">
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-6">
        <div class="card" style="min-height: calc(100vh - 150px);">
          <div class="card-body">
            <?php if ($bannerMode): ?>
              <img class="img-responsive" src="assets/img/banner.png" alt="Library Banner">
            <?php else: ?>
              <h3 class="text-center"><?php echo e($_SESSION['lib'] ?? 'Library'); ?></h3>
            <?php endif; ?>

            <?php if ($news): ?>
              <div class="card-block">
                <div class="card-title text-info h4 text-center">
                  <br><?php echo e($data['nhead']); ?>
                </div>
                <div class="h4 text-center" style="text-align: justify !important;">
                  <br><?php echo nl2br(e($data['nbody'])); ?>
                </div>
                <div class="h4 text-success text-center">
                  <br><?php echo e($data['nfoot']); ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($new_arrivals): ?>
              <h3 class="text-center">New Arrivals</h3>
              <div class="new-arrivals">
                <img src="assets/books/1.png" alt="Book 1">
                <img src="assets/books/2.png" alt="Book 2">
                <img src="assets/books/3.png" alt="Book 3">
                <img src="assets/books/4.png" alt="Book 4">
              </div>
              <div class="new-arrivals">
                <img src="assets/books/5.png" alt="Book 5">
                <img src="assets/books/6.png" alt="Book 6">
                <img src="assets/books/7.png" alt="Book 7">
                <img src="assets/books/8.png" alt="Book 8">
              </div>
            <?php endif; ?>

            <?php if ($quote): ?>
              <div class="card-block2" style="min-height: calc(100vh - 430px);">
                <div class="qcard">
                  <div class="qcontent">
                    <h3 class="qsub-heading">Quote for the thought</h3>
                    <blockquote>
                      <h1 class="qheading"><?php echo e($onequote['content'] ?? ''); ?></h1>
                      <p class="qcaption"><strong><?php echo e($onequote['author'] ?? ''); ?></strong></p>
                    </blockquote>
                  </div>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($clock): ?>
              <div class="card-body">
                <div class="analogclock">
                  <div>
                    <div class="cinfo cdate"></div>
                    <div class="cinfo cday"></div>
                  </div>
                  <div class="cdot"></div>
                  <div>
                    <div class="chour-hand"></div>
                    <div class="cminute-hand"></div>
                    <div class="csecond-hand"></div>
                  </div>
                  <div id="dial">
                    <span class="n3">3</span>
                    <span class="n6">6</span>
                    <span class="n9">9</span>
                    <span class="n12">12</span>
                  </div>
                  <div class="cdiallines"></div>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-md-6 text-center" style="margin-top: 24px;">
        <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
          <span title="System Health" style="font-size:12px; white-space:nowrap;">
            <span id="healthDot" class="kiosk-status-dot"></span><span id="healthText">Online</span>
          </span>
          <h2 style="flex-grow: 1; text-align: center; margin: 0 8px;">In Out Management System</h2>
          <div style="display:flex; align-items:center; gap:8px;">
            <button type="button" id="darkToggle" class="btn btn-sm btn-round btn-default" title="Toggle Dark Mode" style="padding:6px 10px;">
              <i class="material-icons" style="font-size:18px;">brightness_4</i>
            </button>
            <a class="nav-link" href="functions/signout.php" style="display: flex; align-items: center; text-decoration: none; padding: 6px;" title="Logout">
              <i class="material-icons">power_settings_new</i>
            </a>
          </div>
        </div>
        <h3><?php echo e($_SESSION['locname'] ?? ''); ?></h3>

        <form id="scanForm" action="dash.php" method="GET" autocomplete="off">
          <input type="text" name="id" id="usn" class="form-control text-center" style="max-width: 320px; margin: 0 auto 12px; font-size: 20px;" placeholder="Scan Barcode..." value="" autofocus>
        </form>

        <div id="scanResultArea">
          <?php if (isset($d_status)): ?>
            <div class="card-body text-center">
              <?php if ($img_flag): ?>
                <img src="data:image/jpeg;base64,<?php echo base64_encode($e_img); ?>" class="rounded-circle mb-4" alt="Patron Photo">
              <?php else: ?>
                <img src="assets/img/placeholder.png" class="rounded-circle mb-4" alt="Placeholder">
              <?php endif; ?>
              <h4 class="mb-0" style="font-weight: 800;"><?php echo e($e_name); ?></h4>
              <p class="mb-2"><?php echo e($usn); ?></p>
              <?php if (!empty($patron_warning)): ?>
                <div class="alert alert-warning mt-2"><?php echo e($patron_warning); ?></div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <div class="h1 t-shadow">
            <?php if ($d_status === 'OUT'): ?>
              <span class="status-inout text-danger animated flash">OUT</span>
            <?php elseif ($d_status === 'IN'): ?>
              <span class="status-inout text-success animated flash">IN</span>
            <?php endif; ?>
          </div>

          <div class="h2 t-shadow">
            <?php
            $noname = e($_SESSION['noname'] ?? 'ID');
            if ($msg === '1') {
                echo "<span class='animated flash text-primary'>Your {$noname} is: " . e($usn) . "<br>Entry time is: " . e(date('g:i A', strtotime($time))) . "</span>";
            } elseif ($msg === '2') {
                echo "<span class='animated flash text-warning'>You just Checked In.<br>Wait for 10 Seconds to Check Out.</span>";
            } elseif ($msg === '3') {
                echo "<span class='animated flash text-danger'>Invalid or Expired {$noname}<br>Contact Librarian for more details.</span>";
            } elseif ($msg === '4') {
                echo "<span class='animated flash text-success'>Your Exit time is: " . e(date('g:i A', strtotime($time))) . "<br><span class='text-warning'>Total Time Duration: " . e($otime[0] ?? '00:00:00') . "</span></span>";
            } elseif ($msg === '5') {
                echo "<span class='animated flash text-info'>You just Checked Out.<br>Wait for 10 Seconds to Check In.</span>";
            }
            ?>
          </div>
        </div>

        <div id="idleArea" <?php echo ($msg !== null) ? 'style="display:none;"' : ''; ?>>
          <div class="idle">
            <div class="animated pulse infinite">
              <span class="h2 text-info">SCAN YOUR ID CARD</span>
            </div>
            <div class="row">
              <div class="col-md-3">
                <div class="card card-stats">
                  <div class="card-header card-header-info card-header-icon">
                    <div class="card-icon"></div>
                    <p class="card-category">Gentlemen</p>
                    <h3 class="card-title" id="statMale"><?php echo (int)$male[0]; ?></h3>
                  </div>
                  <div class="card-footer">
                    <div class="stats"><i class="material-icons">update</i> Live</div>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="card card-stats">
                  <div class="card-header card-header-rose card-header-icon">
                    <div class="card-icon"></div>
                    <p class="card-category">Ladies</p>
                    <h3 class="card-title" id="statFemale"><?php echo (int)$female[0]; ?></h3>
                  </div>
                  <div class="card-footer">
                    <div class="stats"><i class="material-icons">update</i> Live</div>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="card card-stats">
                  <div class="card-header card-header-success card-header-icon">
                    <div class="card-icon"></div>
                    <p class="card-category">Checked In</p>
                    <h3 class="card-title" id="statIn"><?php echo (int)$tin[0]; ?></h3>
                  </div>
                  <div class="card-footer">
                    <div class="stats"><i class="material-icons">update</i> Live</div>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="card card-stats">
                  <div class="card-header card-header-warning card-header-icon">
                    <div class="card-icon"></div>
                    <p class="card-category">Day Count</p>
                    <h3 class="card-title" id="statVisit"><?php echo (int)$visit[0]; ?></h3>
                  </div>
                  <div class="card-footer">
                    <div class="stats"><i class="material-icons">update</i> Live</div>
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

<?php if ($clock): ?>
<script src="assets/js/analogclock.js"></script>
<?php endif; ?>

<script type="text/javascript">
(function() {
  var idLabel = <?php echo json_encode($_SESSION['noname'] ?? 'ID'); ?>;
  var inputEl = document.getElementById('usn');
  var formEl = document.getElementById('scanForm');
  var resultArea = document.getElementById('scanResultArea');
  var idleArea = document.getElementById('idleArea');
  var resetTimer = null;

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function playTone(freq, duration, type) {
    try {
      var AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      var ctx = new AudioCtx();
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.type = type || 'sine';
      osc.frequency.value = freq;
      osc.connect(gain);
      gain.connect(ctx.destination);
      gain.gain.setValueAtTime(0.08, ctx.currentTime);
      osc.start();
      osc.stop(ctx.currentTime + duration);
    } catch (e) {}
  }

  function scheduleReset() {
    if (resetTimer) clearTimeout(resetTimer);
    resetTimer = setTimeout(function() {
      resultArea.innerHTML = '';
      idleArea.style.display = '';
      inputEl.focus();
    }, 5200);
  }

  function renderScan(data) {
    var html = '';
    if (data.status) {
      var imgSrc = data.image_b64
        ? 'data:image/jpeg;base64,' + data.image_b64
        : 'assets/img/placeholder.png';
      html += '<div class="card-body text-center">';
      html += '<img src="' + imgSrc + '" class="rounded-circle mb-4" alt="Patron Photo">';
      html += '<h4 class="mb-0" style="font-weight:800;">' + escapeHtml(data.name) + '</h4>';
      html += '<p class="mb-2">' + escapeHtml(data.usn) + '</p>';
      if (data.warning) {
        html += '<div class="alert alert-warning mt-2">' + escapeHtml(data.warning) + '</div>';
      }
      html += '</div>';
    }

    html += '<div class="h1 t-shadow">';
    if (data.status === 'OUT') {
      html += '<span class="status-inout text-danger animated flash">OUT</span>';
    } else if (data.status === 'IN') {
      html += '<span class="status-inout text-success animated flash">IN</span>';
    }
    html += '</div><div class="h2 t-shadow">';

    if (data.msg === '1') {
      html += '<span class="animated flash text-primary">Your ' + escapeHtml(idLabel) + ' is: ' + escapeHtml(data.usn) + '<br>Entry time is: ' + escapeHtml(data.time) + '</span>';
      playTone(880, 0.14, 'sine');
    } else if (data.msg === '2') {
      html += '<div class="cooldown-ring" id="cdRing">10</div><br><span class="animated flash text-warning">You just Checked In.<br>Wait for 10 Seconds to Check Out.</span>';
      playTone(440, 0.18, 'triangle');
    } else if (data.msg === '3') {
      html += '<span class="animated flash text-danger">Invalid or Expired ' + escapeHtml(idLabel) + '<br>Contact Librarian for more details.</span>';
      playTone(220, 0.35, 'sawtooth');
    } else if (data.msg === '4') {
      html += '<span class="animated flash text-success">Your Exit time is: ' + escapeHtml(data.time) + '<br><span class="text-warning">Total Time Duration: ' + escapeHtml(data.duration) + '</span></span>';
      playTone(660, 0.14, 'sine');
    } else if (data.msg === '5') {
      html += '<div class="cooldown-ring" id="cdRing">10</div><br><span class="animated flash text-info">You just Checked Out.<br>Wait for 10 Seconds to Check In.</span>';
      playTone(440, 0.18, 'triangle');
    }
    html += '</div>';

    idleArea.style.display = 'none';
    resultArea.innerHTML = html;

    var ringEl = document.getElementById('cdRing');
    if (ringEl) {
      var secsLeft = 10;
      var cdTimer = setInterval(function() {
        secsLeft--;
        if (secsLeft <= 0 || !document.getElementById('cdRing')) {
          clearInterval(cdTimer);
          return;
        }
        ringEl.textContent = String(secsLeft);
      }, 1000);
    }

    if (data.stats) {
      document.getElementById('statMale').textContent = data.stats.male;
      document.getElementById('statFemale').textContent = data.stats.female;
      document.getElementById('statIn').textContent = data.stats.in;
      document.getElementById('statVisit').textContent = data.stats.visit;
    }

    scheduleReset();
  }

  var QUEUE_KEY = 'inoutOfflineQueue';
  function getQueue() {
    try { return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]'); } catch (e) { return []; }
  }
  function saveQueue(q) {
    try { localStorage.setItem(QUEUE_KEY, JSON.stringify(q)); } catch (e) {}
  }
  function flushOfflineQueue() {
    var q = getQueue();
    if (!q.length) return;
    var next = q[0];
    fetch('api/scan.php?id=' + encodeURIComponent(next.card), { credentials: 'same-origin' })
      .then(function(r) { return r.json(); })
      .then(function() {
        q.shift();
        saveQueue(q);
        if (q.length) flushOfflineQueue();
      })
      .catch(function() {});
  }

  formEl.addEventListener('submit', function(e) {
    e.preventDefault();
    var card = inputEl.value.trim();
    if (!card) return;
    inputEl.value = '';
    fetch('api/scan.php?id=' + encodeURIComponent(card), { credentials: 'same-origin' })
      .then(function(r) { return r.json(); })
      .then(renderScan)
      .catch(function() {
        var q = getQueue();
        q.push({ card: card, ts: Date.now() });
        saveQueue(q);
        idleArea.style.display = 'none';
        resultArea.innerHTML = '<div class="alert alert-warning"><h4>Queued Offline (' + q.length + ' pending)</h4><p>' + escapeHtml(card) + ' will sync automatically when online.</p></div>';
        scheduleReset();
      });
  });

  window.addEventListener('online', flushOfflineQueue);
  setInterval(flushOfflineQueue, 30000);

  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').catch(function() {});
  }

  document.addEventListener('click', function() { inputEl.focus(); });
  inputEl.focus();

  // Dark mode persistence
  var darkToggle = document.getElementById('darkToggle');
  if (localStorage.getItem('kioskDark') === '1') {
    document.body.classList.add('kiosk-dark');
  }
  if (darkToggle) {
    darkToggle.addEventListener('click', function(ev) {
      ev.stopPropagation();
      document.body.classList.toggle('kiosk-dark');
      localStorage.setItem('kioskDark', document.body.classList.contains('kiosk-dark') ? '1' : '0');
      inputEl.focus();
    });
  }

  // Live DB health check every 60s
  function checkHealth() {
    var dot = document.getElementById('healthDot');
    var txt = document.getElementById('healthText');
    if (!dot || !txt) return;
    fetch('api/health.php', { credentials: 'same-origin' })
      .then(function(r) { return r.json(); })
      .then(function(res) {
        if (res && res.ok) {
          dot.classList.remove('offline');
          txt.textContent = 'Online';
        } else {
          dot.classList.add('offline');
          txt.textContent = 'DB Issue';
        }
      })
      .catch(function() {
        dot.classList.add('offline');
        txt.textContent = 'Offline';
      });
  }
  checkHealth();
  setInterval(checkHealth, 60000);

  <?php if ($msg !== null): ?>
    scheduleReset();
  <?php endif; ?>
})();
</script>
<!-- MAIN CONTENT ENDS -->
<?php
require_once __DIR__ . '/template/footer.php';
?>
