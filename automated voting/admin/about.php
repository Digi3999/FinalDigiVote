<?php
// admin/about.php
session_start();
// if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>DigiVote • About (Admin)</title>

  <!-- Inter font (same as dashboard) -->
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

    /* ===== Header (copied) ===== */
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

    /* ===== Sidebar (copied) ===== */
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
    .nav a.active{ background:#eef2ff; color:#2746e6 }

    /* ===== Floating Toggle (copied) ===== */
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

    /* ===== Main wrapper (copied) ===== */
    .main{
      margin-top:calc(var(--header-h) + 14px);
      margin-left:var(--sidebar-w);
      padding: 0 min(4vw, 32px) 28px;
      transition:margin-left .25s ease;
      min-height:calc(100dvh - var(--header-h));
    }
    .main.expanded{ margin-left:var(--sidebar-w-collapsed) }

    /* ===== Your About page styles (unchanged) ===== */
    .hero{
      position:relative; overflow:hidden; border-radius:18px; padding:28px;
      background: radial-gradient(1200px 400px at -10% -40%, #e0e7ff, transparent 60%),
                  radial-gradient(900px 300px at 130% 10%, #ccfbf1, transparent 60%),
                  linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
      border:1px solid var(--line); box-shadow:0 8px 24px rgba(2,6,23,.06);
    }
    .hero-title{font-size:32px;line-height:1.2;margin:0 0 6px 0;font-weight:900;letter-spacing:.3px;color:#0f172a}
    .hero-sub{margin:0;color:var(--muted)}
    .badge-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
    .badge{display:inline-flex;align-items:center;gap:8px;padding:6px 10px;border-radius:999px;font-weight:700;font-size:12px;border:1px solid var(--line);background:#fff}
    .badge .dot{width:8px;height:8px;border-radius:999px}
    .dot-green{background:#22c55e} .dot-amber{background:#f59e0b} .dot-blue{background:#1d4ed8}
    .stats{margin-top:18px;display:grid;grid-template-columns:repeat(3,1fr);gap:14px;max-width:680px}
    .stat{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 14px;text-align:center}
    .stat strong{font-size:20px}
    .grid{margin-top:24px;display:grid;grid-template-columns:1.2fr .8fr;gap:18px}
    @media (max-width: 1024px){ .grid{grid-template-columns:1fr} }
    .card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:20px;box-shadow:0 8px 20px rgba(2,6,23,.05)}
    .card h3{margin:0 0 12px 0;font-size:20px}
    .lead{color:#111827;font-size:15.5px;line-height:1.8}
    .list{margin:8px 0 0 0;padding:0;list-style:none;display:grid;gap:8px}
    .list li{display:flex;gap:10px;align-items:flex-start}
    .check{font-weight:700;color:#22c55e}
    .steps{counter-reset:s;display:grid;gap:10px}
    .step{display:flex;gap:12px}
    .num{counter-increment:s;background:#eef2ff;color:#1d4ed8;border:1px solid #c7d2fe;font-weight:800;width:28px;height:28px;border-radius:8px;display:grid;place-items:center}
    .step p{margin:0;color:#334155}
    .team{margin-top:18px}
    .team h3{margin:0 0 8px 0}
    .team-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px}
    @media (max-width: 1100px){ .team-grid{grid-template-columns:repeat(3,1fr)} }
    @media (max-width: 640px){ .team-grid{grid-template-columns:repeat(2,1fr)} }
    .member{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px;text-align:center}
    .avatar{width:64px;height:64px;border-radius:50%;margin:6px auto 8px auto;display:block;background:linear-gradient(135deg,#e2e8f0,#fff)}
    .member strong{display:block}
    .muted{color:#6b7280;font-size:12px}
    .foot{margin-top:18px;display:grid;gap:10px}
    .info{background:#f8fafc;border:1px dashed #dbeafe;border-radius:12px;padding:12px}
  </style>
</head>
<body>

  <!-- Header (same as dashboard) -->
  <header class="app-header">
    <div class="brand">
      <img src="../images/dowload.png" alt="STI Logo">
      <div class="brand-title">DigiVote</div>
    </div>
  
    </div>
  </header>

  <!-- Sidebar (same structure) -->
  <aside id="sidebar" class="sidebar">
    <nav class="nav">
      <a href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
      <a href="applicants.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
      <a href="voting.php"><span class="icon">🗳</span><span class="label">Voting</span></a>
      <a href="results.php"><span class="icon">📊</span><span class="label">Results</span></a>
      <a href="set_date.php"><span class="icon">🗓</span><span class="label">Set Time & Date</span></a>
      <a href="admin_statistics.php"><span class="icon">📈</span><span class="label">Statistics</span></a>
      <a href="admin_helpdesk.php"><span class="icon">❓</span><span class="label">Helpdesk</span></a>
      <a class="active" href="about.php"><span class="icon">ℹ️</span><span class="label">About</span></a>
      <a href="add_user.php"><span class="icon">➕</span><span class="label">Add User</span></a>
      <a href="archive_results.php"><span class="icon">📁</span><span class="label">Archive Results</span></a>
      <a href="logout.php"><span class="icon">➡️</span><span class="label">Logout</span></a>
    </nav>
  </aside>

  <!-- Floating toggle (same behavior) -->
  <button id="sidebarToggle" class="floating-toggle" aria-label="Toggle sidebar">☰</button>

  <!-- Main (YOUR About content, unchanged) -->
  <main id="main" class="main">
    <section class="hero">
      <h1 class="hero-title">About DigiVote</h1>
      <p class="hero-sub">Automated Voting Management System for STI College Malaybalay</p>

      <div class="badge-row">
        <span class="badge"><span class="dot dot-green"></span> Secure & Verified</span>
        <span class="badge"><span class="dot dot-blue"></span> Real-time Results</span>
        <span class="badge"><span class="dot dot-amber"></span> Admin Workflows</span>
      </div>

      <div class="stats">
        <div class="stat"><strong>1</strong><div class="muted">Institution</div></div>
        <div class="stat"><strong>100%</strong><div class="muted">Duplicate-vote Prevention</div></div>
        <div class="stat"><strong>Realtime</strong><div class="muted">Tally & Visibility</div></div>
      </div>

      <div class="grid">
        <div class="card">
          <h3>Our Mission</h3>
          <p class="lead">
            We’re a team of <strong>BS Information Systems</strong> students from
            <strong>STI College Malaybalay</strong> committed to modernizing campus elections.
            DigiVote replaces manual and email-based processes with a secure, transparent,
            and accessible platform that integrates <strong>Microsoft school account authentication</strong>.
          </p>
          <ul class="list">
            <li><span class="check">✔</span><span>Eliminate duplicate voting and reduce human error in canvassing.</span></li>
            <li><span class="check">✔</span><span>Deliver <strong>real-time</strong> results and clear audit trails.</span></li>
            <li><span class="check">✔</span><span>Promote fairness, accessibility, and student engagement.</span></li>
          </ul>
        </div>

        <div class="card">
          <h3>How DigiVote Works</h3>
          <div class="steps">
            <div class="step"><div class="num">1</div><p>Users authenticate using verified Microsoft school accounts.</p></div>
            <div class="step"><div class="num">2</div><p>Admins configure positions, candidates, and voting windows.</p></div>
            <div class="step"><div class="num">3</div><p>Votes are validated, tallied instantly, and surfaced to authorized panels.</p></div>
          </div>
        </div>
      </div>

      <div class="team card">
        <h3>Meet the Team</h3>
        <div class="team-grid">
          <div class="member"><div class="avatar"></div><strong>Mark Timothy Lloyd Amit</strong><span class="muted">Project Lead</span></div>
          <div class="member"><div class="avatar"></div><strong>Ryan Clint C. Arquita</strong><span class="muted">Backend</span></div>
          <div class="member"><div class="avatar"></div><strong>Remelyn B. Parinasan</strong><span class="muted">Research</span></div>
          <div class="member"><div class="avatar"></div><strong>Christian Paul C. Quilas</strong><span class="muted">Frontend</span></div>
          <div class="member"><div class="avatar"></div><strong>Josiah James Vestidas</strong><span class="muted">QA & Docs</span></div>
        </div>
      </div>

      <div class="foot">
        <div class="info">
          <strong>Adviser:</strong> Ms. Mapple F. Ucab &nbsp; • &nbsp;
          <strong>Program:</strong> BS Information Systems &nbsp; • &nbsp;
          <strong>Campus:</strong> STI College Malaybalay
        </div>
      </div>
    </section>
  </main>

  <script>
    // Sidebar collapse persistence (same as dashboard)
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

