<?php
/* admin/applicants.php — Applicants page using the EXACT dashboard header + sidebar + floating toggle */
require_once 'dbcon.php';
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

/* --------- Aggregate counts --------- */
$total_senior   = (int)$pdo->query("SELECT COUNT(*) AS c FROM applicants WHERE TRIM(LOWER(year_level)) = 'senior high school'")->fetch(PDO::FETCH_ASSOC)['c'];
$total_tertiary = (int)$pdo->query("SELECT COUNT(*) AS c FROM applicants WHERE TRIM(LOWER(year_level)) = 'college'")->fetch(PDO::FETCH_ASSOC)['c'];

$pending  = (int)$pdo->query("SELECT COUNT(*) AS c FROM applicants WHERE TRIM(LOWER(status)) = 'pending'")->fetch(PDO::FETCH_ASSOC)['c'];
$approved = (int)$pdo->query("SELECT COUNT(*) AS c FROM applicants WHERE TRIM(LOWER(status)) = 'approved'")->fetch(PDO::FETCH_ASSOC)['c'];
$denied   = (int)$pdo->query("SELECT COUNT(*) AS c FROM applicants WHERE TRIM(LOWER(status)) = 'denied'")->fetch(PDO::FETCH_ASSOC)['c'];

$deadline = "April 7, 2025";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>DigiVote • Applicants</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />

  <!-- Inter font (same as dashboard) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <style>
    :root{
      /* === SAME shell tokens as dashboard === */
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

    /* ===== Header (copied 1:1) ===== */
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
    .header-actions{display:flex; gap:16px; align-items:center}
    .profile-icon{font-size:22px; text-decoration:none; color:var(--text); transition:color .2s ease}
    .profile-icon:hover{ color:var(--brand-600); }

    /* ===== Sidebar (copied 1:1) ===== */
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
    .nav a.active{ background:#eef2ff; color:#2746e6 }
    .nav .icon{ width:28px; text-align:center }
    .sidebar.collapsed .label{ display:none }
    .sidebar.collapsed .nav a{ justify-content:center }

    /* ===== Floating Toggle (copied 1:1) ===== */
    .floating-toggle{
      position:fixed;
      left: calc(var(--sidebar-w) - 12px);
      top: calc(var(--header-h) + 12px);
      width:36px; height:36px; display:grid; place-items:center;
      border-radius:999px; background:var(--brand-600); color:#fff; border:none; cursor:pointer;
      box-shadow:0 6px 18px rgba(37, 99, 235, .35);
      z-index:45; transition:left .25s ease;
    }
    .sidebar.collapsed + .floating-toggle{
      left: calc(var(--sidebar-w-collapsed) - 12px);
    }

    /* ===== Main (copied 1:1) ===== */
    .main{
      margin-top:calc(var(--header-h) + 14px);
      margin-left:var(--sidebar-w);
      padding: 0 min(4vw, 32px) 28px;
      transition:margin-left .25s ease;
      min-height:calc(100dvh - var(--header-h));
    }
    .main.expanded{ margin-left:var(--sidebar-w-collapsed) }

    /* ===== Page content styles ===== */
    .panel{
      background:var(--surface); border:1px solid var(--line); border-radius:14px;
      box-shadow:var(--shadow); padding:18px 20px;
    }
    .stat-grid{ display:grid; grid-template-columns:repeat(3,1fr); gap:12px; }
    @media (max-width: 900px){ .stat-grid{ grid-template-columns:repeat(2,1fr); } }
    @media (max-width: 560px){ .stat-grid{ grid-template-columns:1fr; } }
    .stat{
      background:color-mix(in oklab, var(--brand) 4%, var(--surface));
      border:1px solid color-mix(in oklab, var(--brand) 12%, transparent);
      border-radius:12px; padding:14px;
    }
    .stat h6{ margin:0 0 6px 0; font-weight:800; color:color-mix(in oklab, var(--text) 78%, #000); letter-spacing:.2px }
    .stat strong{ font-size:24px }

    .btn-main{
      background:var(--brand-600); color:#fff; border-radius:10px; padding:10px 22px;
      font-weight:800; text-decoration:none; display:inline-block; box-shadow:0 10px 20px var(--ring);
    }
    .btn-main:active{ transform:translateY(1px) }
  </style>
</head>
<body>

  <!-- ===== Header ===== -->
  <header class="app-header">
    <div class="brand">
      <img src="../images/dowload.png" alt="STI Logo">
      <div class="brand-title">DigiVote</div>
    </div>
    
    </div>
  </header>

  <!-- ===== Sidebar ===== -->
  <aside id="sidebar" class="sidebar">
    <nav class="nav">
      <a href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
      <a class="active" href="applicants.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
      <a href="voting.php"><span class="icon">🗳</span><span class="label">Voting</span></a>
      <a href="results.php"><span class="icon">📊</span><span class="label">Results</span></a>
      <a href="set_date.php"><span class="icon">🗓</span><span class="label">Set Time & Date</span></a>
      <a href="admin_statistics.php"><span class="icon">📈</span><span class="label">Statistics</span></a>
      <a href="admin_helpdesk.php"><span class="icon">❓</span><span class="label">Helpdesk</span></a>
      <a href="about.php"><span class="icon">ℹ️</span><span class="label">About</span></a>
      <a href="add_user.php"><span class="icon">➕</span><span class="label">Add User</span></a>
      <a href="archive_results.php"><span class="icon">📁</span><span class="label">Archive Results</span></a>
      <a href="logout.php"><span class="icon">➡️</span><span class="label">Logout</span></a>
    </nav>
  </aside>

  <!-- ===== Floating toggle (always visible) ===== -->
  <button id="sidebarToggle" class="floating-toggle" title="Toggle menu" aria-label="Toggle sidebar">☰</button>

  <!-- ===== Main ===== -->
  <main id="main" class="main">
    <h1 style="margin:0 0 14px 0;font-weight:900">Applicants</h1>

    <section class="panel">
      <h3 style="margin:0 0 12px 0; font-weight:800; color:var(--brand-700)">Number of Applicants</h3>

      <div class="stat-grid">
        <div class="stat">
          <h6>Pending</h6>
          <strong><?= $pending ?></strong>
        </div>
        <div class="stat">
          <h6>Approved</h6>
          <strong><?= $approved ?></strong>
        </div>
        <div class="stat">
          <h6>Denied</h6>
          <strong><?= $denied ?></strong>
        </div>
        <div class="stat">
          <h6>Deadline</h6>
          <strong><?= htmlspecialchars($deadline) ?></strong>
        </div>
      </div>
    </section>

    <div style="text-align:center; margin-top:14px;">
      <a href="applicants_list.php" class="btn-main">Proceed</a>
    </div>
  </main>

  <script>
    // === Sidebar collapse with localStorage persistence (same as dashboard) ===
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

    (function restore(){
      const c = localStorage.getItem('admin.sidebar.collapsed') === '1';
      applyCollapsed(c);
    })();

    toggler.addEventListener('click', () => {
      const next = !sidebar.classList.contains('collapsed');
      applyCollapsed(next);
      try { localStorage.setItem('admin.sidebar.collapsed', next ? '1' : '0'); } catch(e){}
    });
  </script>
</body>
</html>


