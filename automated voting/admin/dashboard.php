<?php
session_start();
require 'dbcon.php';

$election = $pdo->query('SELECT * FROM election_schedule ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$application = $pdo->query('SELECT * FROM application_schedule ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);

// compute election status
$election_status = 'No election schedule.';
$status_color = '#6b7280';
if ($election) {
  $start = strtotime($election['start_date'].' '.$election['start_time']);
  $end   = strtotime($election['end_date'].' '.$election['end_time']);
  $now   = time();
  if ($now < $start) { $election_status = 'Voting has not started yet.'; $status_color = '#f59e0b'; }
  elseif ($now > $end) { $election_status = 'Voting is Closed!'; $status_color = '#ef4444'; }
  else { $election_status = 'Voting is Open!'; $status_color = '#10b981'; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>DigiVote • Admin Dashboard</title>

  <!-- Font -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

  <style>
    :root{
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

    /* ===== Header ===== */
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
    .chip{padding:6px 10px; border-radius:999px; font-size:12px; color:var(--muted);
      border:1px dashed color-mix(in oklab, var(--text) 18%, transparent)}
    .profile-icon{
      font-size:22px; text-decoration:none; color:var(--text);
      transition:color .2s ease;
    }
    .profile-icon:hover{ color:var(--brand-600); }

    /* ===== Sidebar ===== */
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
    .nav .icon{ width:28px; text-align:center }
    .sidebar.collapsed .label{ display:none }
    .sidebar.collapsed .nav a{ justify-content:center }

    /* Floating toggle (always visible) */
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

    /* ===== Dashboard ===== */
    .banner{
      background:#1e3a8a; color:#fff; border-radius:16px;
      padding:20px 20px 14px 20px; box-shadow:var(--shadow);
    }
    .banner h1{margin:0 0 6px 0; font-size:22px; font-weight:900}
    .status{font-weight:800}
    .dates{margin-top:8px; color:#dbeafe; font-size:13px}

    .cards{
      display:grid; grid-template-columns:repeat(2,1fr); gap:18px; margin-top:18px;
    }
    @media (max-width:760px){ .cards{grid-template-columns:1fr} }
    .card{
      background:var(--surface); border:1px solid var(--line); border-radius:16px;
      padding:14px; box-shadow:var(--shadow); text-align:center; transition:transform .15s ease
    }
    .card:hover{ transform:translateY(-2px) }
    .card img{ width:100%; border-radius:12px }
    .card h3{ margin:10px 0 8px 0; font-size:16px }
    .go{
      display:inline-block; margin-top:6px; padding:10px 18px; border-radius:10px;
      background:var(--brand-600); color:#fff; text-decoration:none; font-weight:800;
      box-shadow:0 10px 20px var(--ring);
    }
    .go:active{ transform:translateY(1px) }
  </style>
</head>
<body>

  <!-- Header -->
  <header class="app-header">
    <div class="brand">
      <img src="../images/dowload.png" alt="STI Logo">
      <div class="brand-title">DigiVote</div>
    </div>
    <div class="header-actions">
      
      <a href="profile.php" class="profile-icon" aria-label="Profile">👤</a>
    </div>
  </header>

  <!-- Sidebar -->
  <aside id="sidebar" class="sidebar">
    <nav class="nav">
      <a class="active" href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
      <a href="applicants.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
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

  <!-- Floating toggle -->
  <button id="sidebarToggle" class="floating-toggle" aria-label="Toggle sidebar">☰</button>

  <!-- Main -->
  <main id="main" class="main">
    <section class="banner">
      <h1>Welcome to DigiVote!</h1>
      <div class="status" style="color: <?= htmlspecialchars($status_color) ?>"><?= htmlspecialchars($election_status) ?></div>

      <?php if ($election): ?>
        <div class="dates">
          <strong>Start:</strong>
          <?= date('F j, Y', strtotime($election['start_date'])); ?>
          — <?= date('g:i A', strtotime($election['start_time'])); ?>
          &nbsp;&nbsp;|&nbsp;&nbsp;
          <strong>End:</strong>
          <?= date('F j, Y', strtotime($election['end_date'])); ?>
          — <?= date('g:i A', strtotime($election['end_time'])); ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="cards">
      <div class="card">
        <img src="../assets/img/applicant.png" alt="Applicants">
        <h3>Applicants</h3>
        <a href="applicants.php" class="go">Go</a>
      </div>
      <div class="card">
        <img src="../assets/img/result.png" alt="Results">
        <h3>Results</h3>
        <a href="results.php" class="go">Go</a>
      </div>
      <div class="card">
        <img src="../assets/img/vote.png" alt="Set Date & Time">
        <h3>Set Date & Time</h3>
        <a href="set_date.php" class="go">Go</a>
      </div>
      <div class="card">
        <img src="../assets/img/statistic.png" alt="Statistics">
        <h3>Statistics</h3>
        <a href="admin_statistics.php" class="go">Go</a>
      </div>
    </section>
  </main>

  <script>
    // Sidebar collapse persistence
    const sidebar = document.getElementById('sidebar');
    const main    = document.getElementById('main');
    const toggler = document.getElementById('sidebarToggle');

    function applyCollapsed(isCollapsed){
      sidebar.classList.toggle('collapsed', isCollapsed);
      main.classList.toggle('expanded', isCollapsed);
      if(isCollapsed){
        toggler.style.left = 'calc(var(--sidebar-w-collapsed) - 12px)';
      }else{
        toggler.style.left = 'calc(var(--sidebar-w) - 12px)';
      }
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



