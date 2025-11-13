<?php
// admin/set_date.php
session_start();
require 'dbcon.php'; // must define $pdo (PDO)

$success = null;
$errors  = [];

// ---- server-side validation helper
function valid_dt($d) { return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); }
function valid_tm($t) { return preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $t); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $e_start_date = $_POST['e_start_date'] ?? '';
    $e_end_date   = $_POST['e_end_date'] ?? '';
    $e_start_time = $_POST['e_start_time'] ?? '';
    $e_end_time   = $_POST['e_end_time'] ?? '';

    $a_start_date = $_POST['a_start_date'] ?? '';
    $a_end_date   = $_POST['a_end_date'] ?? '';
    $a_start_time = $_POST['a_start_time'] ?? '';
    $a_end_time   = $_POST['a_end_time'] ?? '';

    // required + format checks
    $fields = compact(
      'e_start_date','e_end_date','e_start_time','e_end_time',
      'a_start_date','a_end_date','a_start_time','a_end_time'
    );
    foreach ($fields as $k => $v) if ($v === '') $errors[] = "Missing field: $k";
    if (!valid_dt($e_start_date) || !valid_dt($e_end_date) || !valid_dt($a_start_date) || !valid_dt($a_end_date)) $errors[] = 'Invalid date format.';
    if (!valid_tm($e_start_time) || !valid_tm($e_end_time) || !valid_tm($a_start_time) || !valid_tm($a_end_time)) $errors[] = 'Invalid time format.';

    // logical checks
    if (empty($errors)) {
        $a_start = strtotime("$a_start_date $a_start_time");
        $a_end   = strtotime("$a_end_date $a_end_time");
        $e_start = strtotime("$e_start_date $e_start_time");
        $e_end   = strtotime("$e_end_date $e_end_time");

        if ($a_start >= $a_end) $errors[] = 'Application start must be before application end.';
        if ($e_start >= $e_end) $errors[] = 'Election start must be before election end.';
        if ($a_end > $e_start)  $errors[] = 'Applications must end on/before the election start.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO election_schedule (start_date, end_date, start_time, end_time, updated_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$e_start_date, $e_end_date, $e_start_time, $e_end_time]);

            $stmt = $pdo->prepare("
                INSERT INTO application_schedule (start_date, end_date, start_time, end_time, updated_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$a_start_date, $a_end_date, $a_start_time, $a_end_time]);

            $pdo->commit();
            $success = 'Schedules saved successfully!';
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Database error: ' . htmlspecialchars($ex->getMessage());
        }
    }
}

// latest records for prefill
$election     = $pdo->query('SELECT * FROM election_schedule ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
$application  = $pdo->query('SELECT * FROM application_schedule ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>DigiVote — Set Date & Time</title>

  <!-- Same font as dashboard -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

  <style>
    :root{
      /* === DASHBOARD SHARED TOKENS (exact copy) === */
      --bg:#f6f7fb; --surface:#ffffff; --text:#0f172a; --muted:#6b7280;
      --brand:#2563eb; --brand-600:#2563eb; --brand-700:#1d4ed8;
      --ring:rgba(37,99,235,.25);
      --shadow:0 10px 25px rgba(2,6,23,.06);
      --radius-lg:16px;
      --sidebar-w:260px; --sidebar-w-collapsed:78px; --header-h:64px;
      --line: color-mix(in oklab, var(--text) 12%, transparent);
    }
    *{box-sizing:border-box}
    html,body{height:100%}
    body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,Segoe UI,Roboto,Arial}

    /* ===== Header (identical to dashboard, NO profile icon) ===== */
    .app-header{
      position:fixed; inset:0 0 auto 0; height:var(--header-h);
      backdrop-filter:saturate(120%) blur(6px);
      background:color-mix(in oklab, var(--surface) 88%, transparent);
      border-bottom:1px solid var(--line);
      display:flex; align-items:center; justify-content:space-between; padding:0 20px; z-index:50;
    }
    .brand{display:flex; gap:12px; align-items:center}
    .brand img{height:42px; border-radius:8px; box-shadow:var(--shadow)}
    .brand-title{font-size:20px; font-weight:800}

    /* ===== Sidebar (identical to dashboard) ===== */
    .sidebar{
      position:fixed; top:var(--header-h); left:0; bottom:0; width:var(--sidebar-w);
      transition:width .25s ease; padding:18px 12px; background:var(--surface);
      border-right:1px solid var(--line); z-index:40;
    }
    .sidebar.collapsed{ width:var(--sidebar-w-collapsed) }
    .nav{ margin-top:46px; display:flex; flex-direction:column; gap:6px }
    .nav a{
      text-decoration:none; color:var(--text); display:flex; align-items:center; gap:12px;
      padding:10px 12px; border-radius:12px; font-weight:600;
    }
    .nav a:hover{ background: color-mix(in oklab, var(--brand) 12%, transparent) }
    .nav .icon{ width:28px; text-align:center }   /* <= exact icon box width */
    .sidebar.collapsed .label{ display:none }
    .sidebar.collapsed .nav a{ justify-content:center }
    .nav a.active{ background: color-mix(in oklab, var(--brand) 14%, transparent); }

    /* Floating toggle (identical & persistent) */
    .floating-toggle{
      position:fixed;
      left: calc(var(--sidebar-w) - 12px);
      top: calc(var(--header-h) + 12px);
      width:36px; height:36px; display:grid; place-items:center;
      border-radius:999px; background:var(--brand-600); color:#fff; border:none; cursor:pointer;
      box-shadow:0 6px 18px rgba(37, 99, 235, .35);
      z-index:45;
      transition:left .25s ease;
    }
    .sidebar.collapsed + .floating-toggle{
      left: calc(var(--sidebar-w-collapsed) - 12px);
    }

    /* ===== Main ===== */
    .main{
      margin-top:calc(var(--header-h) + 14px);
      margin-left:var(--sidebar-w);
      padding: 0 min(4vw, 32px) 28px;
      transition:margin-left .25s ease;
      min-height:calc(100dvh - var(--header-h));
    }
    .main.expanded{ margin-left:var(--sidebar-w-collapsed) }

    /* ===== This page content styles (kept) ===== */
    .panel{max-width:980px;margin:0 auto;background:var(--surface);border:1px solid var(--line);border-radius:16px;
          padding:22px 22px 26px;box-shadow:var(--shadow)}
    .h-title{display:flex;align-items:center;gap:10px;margin:0 0 10px 0}
    .h-title .dot{width:10px;height:10px;border-radius:999px;background:var(--brand)}
    .section{margin-top:18px;padding:10px 14px;border:1px solid var(--line);border-radius:10px;background:#f8fafc;font-weight:800}
    .grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-top:14px}
    @media (max-width: 900px){ .grid{grid-template-columns:repeat(2,1fr)} }
    @media (max-width: 560px){ .grid{grid-template-columns:1fr} }

    .fld{background:linear-gradient(180deg,#0e7490,#075985);color:#fff;border-radius:12px;border:1px solid #0ea5e9;
         padding:12px 10px;text-align:center;box-shadow:inset 0 1px 0 rgba(255,255,255,.15)}
    .lbl{font-size:12px;opacity:.95;margin-bottom:8px}
    .pill{background:rgba(255,255,255,.12);border-radius:10px;padding:8px 10px;display:flex;align-items:center;gap:8px;justify-content:center}
    .pill input{background:transparent;border:0;color:#fff;outline:none;text-align:center;font-weight:700;width:100%}
    .help{font-size:12px;opacity:.9;margin-top:6px}

    .actions{display:flex;gap:10px;justify-content:flex-end;margin-top:16px}
    .btn{appearance:none;border:0;border-radius:10px;padding:10px 16px;font-weight:800;cursor:pointer}
    .btn.save{background:var(--brand-600);color:#fff;box-shadow:0 10px 20px var(--ring)}
    .btn.save:hover{filter:brightness(.96)}
    .btn.reset{background:#e2e8f0}
    .btn.reset:hover{filter:brightness(.98)}

    .toast{max-width:980px;margin:0 auto 12px auto;border-radius:12px;border:1px solid; padding:10px 14px;font-weight:700}
    .ok{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
    .bad{background:#fef2f2;border-color:#fecaca;color:#7f1d1d}
  </style>
</head>
<body>

  <!-- Header (no profile icon) -->
  <header class="app-header">
    <div class="brand">
      <img src="../images/dowload.png" alt="STI Logo">
      <div class="brand-title">DigiVote</div>
    </div>
    <div></div>
  </header>

  <!-- Sidebar -->
  <aside id="sidebar" class="sidebar">
    <nav class="nav">
      <a href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
      <a href="applicants.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
      <a href="voting.php"><span class="icon">🗳</span><span class="label">Voting</span></a>
      <a href="results.php"><span class="icon">📊</span><span class="label">Results</span></a>
      <a class="active" href="set_date.php"><span class="icon">🗓</span><span class="label">Set Time & Date</span></a>
      <a href="admin_statistics.php"><span class="icon">📈</span><span class="label">Statistics</span></a>
      <a href="admin_helpdesk.php"><span class="icon">❓</span><span class="label">Helpdesk</span></a>
      <a href="about.php"><span class="icon">ℹ️</span><span class="label">About</span></a>
      <a href="add_user.php"><span class="icon">➕</span><span class="label">Add User</span></a>
      <a href="archive_results.php"><span class="icon">📁</span><span class="label">Archive Results</span></a>
      <a href="logout.php"><span class="icon">➡️</span><span class="label">Logout</span></a>
    </nav>
  </aside>

  <!-- Floating toggle -->
  <button id="sidebarToggle" class="floating-toggle" aria-label="Toggle sidebar">☰</button>

  <!-- Main -->
  <main id="main" class="main">
    <?php if ($success): ?><div class="toast ok"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($errors):  ?><div class="toast bad"><?= htmlspecialchars(implode(' • ', $errors)) ?></div><?php endif; ?>

    <form method="post" class="panel" id="scheduleForm" novalidate>
      <h2 class="h-title"><span class="dot"></span>Set Date & Time</h2>

      <!-- Applications -->
      <div class="section">Submission of Applications</div>
      <div class="grid">
        <div class="fld">
          <div class="lbl">START DATE</div>
          <div class="pill"><input type="date" name="a_start_date" id="a_start_date" value="<?= htmlspecialchars($application['start_date'] ?? '') ?>" required></div>
          
        </div>
        <div class="fld">
          <div class="lbl">END DATE</div>
          <div class="pill"><input type="date" name="a_end_date" id="a_end_date" value="<?= htmlspecialchars($application['end_date'] ?? '') ?>" required></div>
          
        </div>
        <div class="fld">
          <div class="lbl">START TIME</div>
          <div class="pill"><input type="time" name="a_start_time" id="a_start_time" value="<?= htmlspecialchars($application['start_time'] ?? '') ?>" required></div>
        </div>
        <div class="fld">
          <div class="lbl">END TIME</div>
          <div class="pill"><input type="time" name="a_end_time" id="a_end_time" value="<?= htmlspecialchars($application['end_time'] ?? '') ?>" required></div>
        </div>
      </div>

      <!-- Elections -->
      <div class="section">Elections</div>
      <div class="grid">
        <div class="fld">
          <div class="lbl">START DATE</div>
          <div class="pill"><input type="date" name="e_start_date" id="e_start_date" value="<?= htmlspecialchars($election['start_date'] ?? '') ?>" required></div>
          
        </div>
        <div class="fld">
          <div class="lbl">END DATE</div>
          <div class="pill"><input type="date" name="e_end_date" id="e_end_date" value="<?= htmlspecialchars($election['end_date'] ?? '') ?>" required></div>
        </div>
        <div class="fld">
          <div class="lbl">START TIME</div>
          <div class="pill"><input type="time" name="e_start_time" id="e_start_time" value="<?= htmlspecialchars($election['start_time'] ?? '') ?>" required></div>
        </div>
        <div class="fld">
          <div class="lbl">END TIME</div>
          <div class="pill"><input type="time" name="e_end_time" id="e_end_time" value="<?= htmlspecialchars($election['end_time'] ?? '') ?>" required></div>
        </div>
      </div>

      <div class="actions">
       
        <button type="submit" class="btn save">Save Schedules</button>
      </div>
    </form>
  </main>

  <script>
    // Collapse state matching dashboard
    const sidebar = document.getElementById('sidebar');
    const main    = document.getElementById('main');
    const toggler = document.getElementById('sidebarToggle');

    function applyCollapsed(isCollapsed){
      sidebar.classList.toggle('collapsed', isCollapsed);
      main.classList.toggle('expanded', isCollapsed);
      toggler.style.left = isCollapsed
        ? 'calc(var(--sidebar-w-collapsed) - 12px)'
        : 'calc(var(--sidebar-w) - 12px)';
    }

    // restore saved state
    (function restore(){
      const c = localStorage.getItem('admin.sidebar.collapsed') === '1';
      applyCollapsed(c);
    })();

    toggler.addEventListener('click', () => {
      const next = !sidebar.classList.contains('collapsed');
      applyCollapsed(next);
      try { localStorage.setItem('admin.sidebar.collapsed', next ? '1' : '0'); } catch(e){}
    });

    // form constraints
    const aStartD = document.getElementById('a_start_date');
    const aEndD   = document.getElementById('a_end_date');
    const eStartD = document.getElementById('e_start_date');
    const eEndD   = document.getElementById('e_end_date');

    function syncConstraints(){
      aEndD.min   = aStartD.value || '';
      eStartD.min = aEndD.value || aStartD.value || '';
      eEndD.min   = eStartD.value || '';
    }
    [aStartD, aEndD, eStartD].forEach(el => el.addEventListener('change', syncConstraints));
    syncConstraints();

    document.getElementById('scheduleForm').addEventListener('submit', (e) => {
      const aStart = new Date(aStartD.value + 'T' + (document.getElementById('a_start_time').value || '00:00'));
      const aEnd   = new Date(aEndD.value   + 'T' + (document.getElementById('a_end_time').value   || '00:00'));
      const eStart = new Date(eStartD.value + 'T' + (document.getElementById('e_start_time').value || '00:00'));
      const eEnd   = new Date(eEndD.value   + 'T' + (document.getElementById('e_end_time').value   || '00:00'));
      let msg = '';
      if (aStart >= aEnd) msg = 'Application start must be before its end.';
      else if (eStart >= eEnd) msg = 'Election start must be before its end.';
      else if (aEnd > eStart) msg = 'Applications must end on/before election start.';
      if (msg) { e.preventDefault(); alert(msg); }
    });
  </script>
</body>
</html>

