<?php
require 'dbcon.php';

/* -------------------- Metrics -------------------- */
$totalVoters    = (int) $pdo->query("SELECT COUNT(*) FROM voters")->fetchColumn();
$activeVoters   = (int) $pdo->query("SELECT COUNT(*) FROM voters WHERE account = 'Active'")->fetchColumn();
$inactiveVoters = (int) $pdo->query("SELECT COUNT(*) FROM voters WHERE account = 'Inactive'")->fetchColumn();

$withEmail      = (int) $pdo->query("SELECT COUNT(*) FROM voters WHERE voters_email IS NOT NULL AND TRIM(voters_email) <> ''")->fetchColumn();
$withoutEmail   = max(0, $totalVoters - $withEmail);

/* Grouped data */
$yearData = $pdo->query("
  SELECT COALESCE(NULLIF(TRIM(year_level), ''), 'Unspecified') AS label, COUNT(*) AS count
  FROM voters GROUP BY label ORDER BY label
")->fetchAll(PDO::FETCH_ASSOC);

$courseData = $pdo->query("
  SELECT COALESCE(NULLIF(TRIM(course), ''), 'Unspecified') AS label, COUNT(*) AS count
  FROM voters GROUP BY label ORDER BY label
")->fetchAll(PDO::FETCH_ASSOC);

$sectionData = $pdo->query("
  SELECT COALESCE(NULLIF(TRIM(section), ''), 'Unspecified') AS label, COUNT(*) AS count
  FROM voters GROUP BY label ORDER BY label
")->fetchAll(PDO::FETCH_ASSOC);

/* Safe JSON */
function j($v) { return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>DigiVote • Statistics</title>

<!-- Font -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

<!-- Chart.js -->
<script src="assets/js/chart.umd.min.js" defer></script>
<script>
window.addEventListener('DOMContentLoaded', () => {
  if (!window.Chart) {
    const s=document.createElement('script');
    s.src='https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
    s.defer=true; document.head.appendChild(s);
  }
});
</script>

<style>
:root{
  --bg:#f6f7fb; --surface:#ffffff; --text:#0f172a; --muted:#6b7280;
  --brand:#2563eb; --brand-600:#2563eb; --brand-700:#1d4ed8;
  --ring:rgba(37,99,235,.25); --shadow:0 10px 25px rgba(2,6,23,.06);
  --sidebar-w:260px; --sidebar-w-collapsed:78px; --header-h:64px;
  --line: color-mix(in oklab, var(--text) 12%, transparent);
  --card:#173b8a; --radius:18px;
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
.nav a.active{ background: color-mix(in oklab, var(--brand) 14%, transparent); }

/* ===== Floating Toggle ===== */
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

/* ===== Main ===== */
.main{
  margin-top:calc(var(--header-h) + 14px);
  margin-left:var(--sidebar-w);
  padding: 0 min(4vw,32px) 28px;
  transition:margin-left .25s ease;
  min-height:calc(100dvh - var(--header-h));
}
.main.expanded{ margin-left:var(--sidebar-w-collapsed) }

/* ===== Statistics Content ===== */
.page-title{ font-size:26px; font-weight:900; margin:0 0 16px }
.grid{display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:18px}
.card{
  background:var(--card); color:#fff; border-radius:16px;
  padding:18px; box-shadow:var(--shadow);
}
.card h3{margin:0 0 8px; font-size:18px}
.big{font-size:44px; font-weight:900; margin:8px 0 0}
.chart-holder{position:relative; height:220px}
.chips{display:flex; gap:8px; flex-wrap:wrap; margin-top:10px}
.chip{padding:6px 10px; border-radius:999px; background:rgba(255,255,255,.12);
      border:1px solid rgba(255,255,255,.25); font-size:12px; font-weight:700}
.section{background:#fff; border:1px solid var(--line); border-radius:14px; padding:10px 14px; box-shadow:var(--shadow); margin-top:20px}
.section h2{margin:0; font-size:16px; color:#0f172a}
</style>
</head>
<body>

<!-- Header -->
<header class="app-header">
  <div class="brand">
    <img src="../images/dowload.png" alt="STI Logo">
    <div class="brand-title">DigiVote</div>
  </div>
  
</header>

<!-- Sidebar -->
<aside id="sidebar" class="sidebar">
  <nav class="nav">
    <a href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
    <a href="applicants.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
    <a href="voting.php"><span class="icon">🗳</span><span class="label">Voting</span></a>
    <a href="results.php"><span class="icon">📊</span><span class="label">Results</span></a>
    <a href="set_date.php"><span class="icon">🗓</span><span class="label">Set Time & Date</span></a>
    <a href="admin_statistics.php" class="active"><span class="icon">📈</span><span class="label">Statistics</span></a>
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
  <h1 class="page-title">📊 Statistics Overview</h1>

  <!-- Top summary -->
  <div class="grid">
    <section class="card">
      <h3>Total Voters</h3>
      <div class="big"><?= number_format($totalVoters) ?></div>
      <div class="chips">
        <span class="chip">Active: <strong><?= number_format($activeVoters) ?></strong></span>
        <span class="chip">Inactive: <strong><?= number_format($inactiveVoters) ?></strong></span>
      </div>
    </section>

    <section class="card">
      <h3>Active vs Inactive</h3>
      <div class="chart-holder"><canvas id="statusChart"></canvas></div>
      <div class="chips"><span class="chip">Active</span><span class="chip">Inactive</span></div>
    </section>

    <section class="card">
      <h3>Email Availability</h3>
      <div class="chart-holder"><canvas id="emailChart"></canvas></div>
      <div class="chips"><span class="chip">With Email</span><span class="chip">No Email</span></div>
    </section>
  </div>

  <!-- Year Levels -->
  <div class="section"><h2>Year Levels</h2></div>
  <div class="grid">
    <?php if (!$yearData): ?>
      <section class="card"><h3>No Year Level data</h3></section>
    <?php else: foreach ($yearData as $i=>$row): ?>
      <section class="card">
        <h3><?= htmlspecialchars($row['label']) ?></h3>
        <div class="chart-holder"><canvas id="yearChart<?= $i ?>"></canvas></div>
        <div class="chips"><span class="chip">Count: <strong><?= (int)$row['count'] ?></strong></span></div>
      </section>
    <?php endforeach; endif; ?>
  </div>

  <!-- Courses -->
  <div class="section"><h2>Courses</h2></div>
  <div class="grid">
    <?php if (!$courseData): ?>
      <section class="card"><h3>No Course data</h3></section>
    <?php else: foreach ($courseData as $i=>$row): ?>
      <section class="card">
        <h3><?= htmlspecialchars($row['label']) ?></h3>
        <div class="chart-holder"><canvas id="courseChart<?= $i ?>"></canvas></div>
        <div class="chips"><span class="chip">Count: <strong><?= (int)$row['count'] ?></strong></span></div>
      </section>
    <?php endforeach; endif; ?>
  </div>

  <!-- Sections -->
  <div class="section"><h2>Sections</h2></div>
  <div class="grid">
    <?php if (!$sectionData): ?>
      <section class="card"><h3>No Section data</h3></section>
    <?php else: foreach ($sectionData as $i=>$row): ?>
      <section class="card">
        <h3><?= htmlspecialchars($row['label']) ?></h3>
        <div class="chart-holder"><canvas id="sectionChart<?= $i ?>"></canvas></div>
        <div class="chips"><span class="chip">Count: <strong><?= (int)$row['count'] ?></strong></span></div>
      </section>
    <?php endforeach; endif; ?>
  </div>
</main>

<script>
/* Sidebar toggle persistence */
const sidebar=document.getElementById('sidebar');
const main=document.getElementById('main');
const toggler=document.getElementById('sidebarToggle');
function applyCollapsed(isCollapsed){
  sidebar.classList.toggle('collapsed',isCollapsed);
  main.classList.toggle('expanded',isCollapsed);
  toggler.style.left=isCollapsed?'calc(var(--sidebar-w-collapsed) - 12px)':'calc(var(--sidebar-w) - 12px)';
}
(function restore(){
  const c=localStorage.getItem('admin.sidebar.collapsed')==='1';
  applyCollapsed(c);
})();
toggler.addEventListener('click',()=>{
  const next=!sidebar.classList.contains('collapsed');
  applyCollapsed(next);
  try{localStorage.setItem('admin.sidebar.collapsed',next?'1':'0');}catch(e){}
});

/* Charts */
(function waitForChart(cb,t=40){
  if(window.Chart)return cb();
  if(t<=0)return;
  setTimeout(()=>waitForChart(cb,t-1),50);
})(function initCharts(){
  const C={blue:'#3b82f6',amber:'#f59e0b',yellow:'#facc15',green:'#22c55e',teal:'#10b981'};
  const opts={responsive:true,maintainAspectRatio:false,cutout:'72%',plugins:{legend:{display:false}},elements:{arc:{borderWidth:2,borderColor:'#0f172a22'}}};

  new Chart(document.getElementById('statusChart'),{type:'doughnut',data:{labels:['Active','Inactive'],datasets:[{data:[<?= $activeVoters ?>,<?= $inactiveVoters ?>],backgroundColor:[C.yellow,C.blue]}]},options:opts});
  new Chart(document.getElementById('emailChart'),{type:'doughnut',data:{labels:['With Email','No Email'],datasets:[{data:[<?= $withEmail ?>,<?= $withoutEmail ?>],backgroundColor:[C.green,C.blue]}]},options:opts});

  const total=Math.max(<?= $totalVoters ?>,1);
  const years=<?= j($yearData) ?>,courses=<?= j($courseData) ?>,sections=<?= j($sectionData) ?>;
  years.forEach((it,i)=>{const el=document.getElementById('yearChart'+i);if(!el)return;
    new Chart(el,{type:'doughnut',data:{labels:['This','Others'],datasets:[{data:[it.count,total-it.count],backgroundColor:[C.yellow,C.blue]}]},options:opts});
  });
  courses.forEach((it,i)=>{const el=document.getElementById('courseChart'+i);if(!el)return;
    new Chart(el,{type:'doughnut',data:{labels:['This','Others'],datasets:[{data:[it.count,total-it.count],backgroundColor:[C.amber,C.blue]}]},options:opts});
  });
  sections.forEach((it,i)=>{const el=document.getElementById('sectionChart'+i);if(!el)return;
    new Chart(el,{type:'doughnut',data:{labels:['This','Others'],datasets:[{data:[it.count,total-it.count],backgroundColor:[C.teal,C.blue]}]},options:opts});
  });
});
</script>
</body>
</html>


