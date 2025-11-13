<?php
require 'admin/dbcon.php';

/* ---------- Build data (same logic) ---------- */
$courses = $pdo->query("SELECT DISTINCT course FROM voters")->fetchAll(PDO::FETCH_COLUMN);

$courseData = [];
foreach ($courses as $course) {
    $stmtSec = $pdo->prepare("SELECT DISTINCT section FROM voters WHERE course = ?");
    $stmtSec->execute([$course]);
    $sections = $stmtSec->fetchAll(PDO::FETCH_COLUMN);

    $sectionData = [];
    foreach ($sections as $section) {
        $stmtVoted   = $pdo->prepare("SELECT COUNT(*) FROM voters WHERE course = ? AND section = ? AND status = 'Voted'");
        $stmtUnvoted = $pdo->prepare("SELECT COUNT(*) FROM voters WHERE course = ? AND section = ? AND status = 'Unvoted'");
        $stmtVoted->execute([$course, $section]);
        $stmtUnvoted->execute([$course, $section]);

        $sectionData[] = [
            'section'  => $section,
            'voted'    => (int)$stmtVoted->fetchColumn(),
            'unvoted'  => (int)$stmtUnvoted->fetchColumn(),
        ];
    }

    $courseData[] = ['course' => $course, 'sections' => $sectionData];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>DigiVote • Statistics</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"
          crossorigin="anonymous" referrerpolicy="no-referrer"></script>

  <!-- Same look & feel as dashboard -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
    @media (prefers-color-scheme: dark){
      :root{
        --bg:#0b1020; --surface:#0f162d; --text:#e5e7eb; --muted:#94a3b8;
        --brand:#60a5fa; --brand-600:#60a5fa; --brand-700:#3b82f6; --ring:rgba(96,165,250,.25);
        --shadow:0 10px 25px rgba(0,0,0,.35);
      }
    }
    *{box-sizing:border-box}
    html,body{height:100%}
    body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,Segoe UI,Roboto,Arial}

    /* ===== Header (same as dashboard) ===== */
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
    .header-actions{display:flex; gap:10px; align-items:center}
    .chip-top{padding:6px 10px; border-radius:999px; font-size:12px; color:var(--muted);
      border:1px dashed color-mix(in oklab, var(--text) 18%, transparent)}

    /* ===== Sidebar (same as dashboard) ===== */
    .sidebar{
      position:fixed; top:var(--header-h); left:0; bottom:0; width:var(--sidebar-w);
      transition:width .25s ease; padding:18px 12px; background:var(--surface);
      border-right:1px solid var(--line); z-index:40;
    }
    .sidebar.collapsed{ width:var(--sidebar-w-collapsed) }
    .floating-toggle{
      position:absolute; right:-14px; top:14px; width:36px; height:36px; display:grid; place-items:center;
      border-radius:999px; background:var(--brand-600); color:#fff; border:none; cursor:pointer;
      box-shadow:0 6px 18px rgba(37, 99, 235, .35);
    }
    .nav{ margin-top:46px; display:flex; flex-direction:column; gap:6px }
    .nav a{
      text-decoration:none; color:var(--text); display:flex; align-items:center; gap:12px;
      padding:10px 12px; border-radius:12px; font-weight:600;
    }
    .nav a:hover{ background: color-mix(in oklab, var(--brand) 12%, transparent) }
    .nav .icon{ width:28px; text-align:center }
    .sidebar.collapsed .label{ display:none }
    .sidebar.collapsed .nav a{ justify-content:center }
    .sidebar.collapsed .floating-toggle{ right:-18px }

    /* ===== Main (push below header so it never hides) ===== */
    .main{
      margin-top:calc(var(--header-h) + 14px);
      margin-left:var(--sidebar-w);
      padding: 0 min(4vw, 32px) 28px;
      transition:margin-left .25s ease;
      min-height:calc(100dvh - var(--header-h));
    }
    .main.expanded{ margin-left:var(--sidebar-w-collapsed) }

    .page-head{ margin-bottom:14px }
    .h1{ font-size:clamp(24px,2.2vw,32px); font-weight:800; margin:0 0 6px }
    .sub{ color:var(--muted); margin:0 }

    /* ===== Course & section cards ===== */
    .course-box{
      background:var(--surface); padding:18px; border-radius:var(--radius-lg);
      margin:18px 0 26px; border:1px solid color-mix(in oklab, var(--text) 10%, transparent);
      box-shadow:var(--shadow);
    }
    .course-title{ font-size:22px; font-weight:800; text-align:center; margin:4px 0 14px }
    .section-container{ display:flex; flex-wrap:wrap; gap:16px; justify-content:center }
    .section-card{
      width:340px; background:var(--surface); border:1px solid color-mix(in oklab, var(--text) 10%, transparent);
      border-radius:12px; box-shadow:0 6px 16px rgba(17,24,39,.05); padding:12px;
    }
    .section-card h4{ text-align:center; margin:6px 0 12px }
    .chart-wrap{ position:relative; height:260px } /* responsive canvas */
  </style>
</head>
<body>

  <!-- Header -->
  <header class="app-header">
    <div class="brand">
      <img src="images/dowload.png" alt="STI Logo">
      <div class="brand-title">DigiVote</div>
    </div>
    
    </div>
  </header>

  <!-- Sidebar (exact same links & icons as dashboard) -->
  <aside id="sidebar" class="sidebar">
    <button id="sidebarToggle" class="floating-toggle" title="Toggle menu" aria-label="Toggle sidebar">☰</button>
    <nav class="nav">
      <a href="dashboard.php" title="Home"><span class="icon">🏠</span><span class="label">Home</span></a>
      <a href="results.php" title="Results"><span class="icon">📊</span><span class="label">Results</span></a>
      <a href="candidate_info.php" title="Candidate Info"><span class="icon">👤</span><span class="label">Candidate Info</span></a>
      <a href="statistics.php" title="Statistics"><span class="icon">📈</span><span class="label">Statistics</span></a>
      <a href="voter_helpdesk.php" title="Helpdesk"><span class="icon">💬</span><span class="label">Helpdesk</span></a>
      <a href="about.php" title="About"><span class="icon">ℹ️</span><span class="label">About</span></a>
      <a href="logout.php" title="Logout"><span class="icon">➡️</span><span class="label">Logout</span></a>
    </nav>
  </aside>

  <!-- Main -->
  <main id="main" class="main">
    <div class="page-head">
      <h1 class="h1">📈 Voting Statistics</h1>
      
    </div>

    <?php foreach ($courseData as $course): ?>
      <section class="course-box">
        <h2 class="course-title"><?= htmlspecialchars($course['course']) ?></h2>

        <div class="section-container">
          <?php foreach ($course['sections'] as $sec): 
            $cid = preg_replace('/[^a-zA-Z0-9_]+/','_', $course['course'].'_'.$sec['section']); ?>
            <article class="section-card">
              <h4>Section: <?= htmlspecialchars($sec['section']) ?></h4>
              <div class="chart-wrap">
                <canvas id="chart_<?= $cid ?>" aria-label="Voted vs Unvoted"></canvas>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </main>

  <script>
    // Sidebar toggle + persistence (same behavior as dashboard)
    const sidebar = document.getElementById('sidebar');
    const main    = document.getElementById('main');
    const toggler = document.getElementById('sidebarToggle');

    toggler.addEventListener('click', () => {
      sidebar.classList.toggle('collapsed');
      main.classList.toggle('expanded');
      try {
        localStorage.setItem('dv.sidebar.collapsed', sidebar.classList.contains('collapsed') ? '1' : '0');
      } catch(e){}
    });

    (function restoreSidebar(){
      try {
        if(localStorage.getItem('dv.sidebar.collapsed') === '1'){
          sidebar.classList.add('collapsed');
          main.classList.add('expanded');
        }
      } catch(e){}
    })();

    // Render charts (responsive)
    <?php foreach ($courseData as $course): ?>
      <?php foreach ($course['sections'] as $sec):
        $cid = preg_replace('/[^a-zA-Z0-9_]+/','_', $course['course'].'_'.$sec['section']);
        $v = (int)$sec['voted']; $u = (int)$sec['unvoted']; ?>
        new Chart(document.getElementById('chart_<?= $cid ?>'), {
          type: 'pie',
          data: {
            labels: ['Voted', 'Unvoted'],
            datasets: [{
              data: [<?= $v ?>, <?= $u ?>],
              backgroundColor: ['#22c55e', '#ef4444']
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { position: 'top' },
              tooltip: { mode: 'index' }
            }
          }
        });
      <?php endforeach; ?>
    <?php endforeach; ?>
  </script>
</body>
</html>


