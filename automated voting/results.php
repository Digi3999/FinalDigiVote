<?php
// results.php — unified with dashboard layout & spacing fix
session_start();
require_once 'admin/dbcon.php';

// (optional) protect page like dashboard
// if (!isset($_SESSION['voters_id'])) { header("Location: login.php"); exit(); }

/* --------- YOUR ORIGINAL QUERY --------- */
$query = "
   SELECT c.candidate_id, 
          CONCAT(c.firstname, ' ', c.lastname) AS name,
          c.position AS position,
          COUNT(v.vote_id) AS total_votes
   FROM candidates c
   LEFT JOIN votes v ON c.candidate_id = v.candidate_id
   GROUP BY c.candidate_id, c.firstname, c.lastname, c.position
   ORDER BY total_votes DESC;
";
$stmt = $pdo->query($query);
if (!$stmt) {
    die('Query failed: ' . implode(' ', $pdo->errorInfo()));
}

/* --------- Group rows by position --------- */
$byPosition = []; // position => ['total'=>int, 'max'=>int, 'rows'=>[]]
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $pos   = $r['position'] ?? 'Uncategorized';
    $name  = $r['name'] ?? 'Unknown';
    $votes = (int)($r['total_votes'] ?? 0);

    if (!isset($byPosition[$pos])) {
        $byPosition[$pos] = ['total' => 0, 'max' => 0, 'rows' => []];
    }
    $byPosition[$pos]['rows'][] = ['name' => $name, 'votes' => $votes];
    $byPosition[$pos]['total'] += $votes;
    if ($votes > $byPosition[$pos]['max']) {
        $byPosition[$pos]['max'] = $votes;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>DigiVote • Results</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />

  <!-- Same font as dashboard -->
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
      --winner:#10b981;
      --chip:#eef2ff;
    }
    @media (prefers-color-scheme: dark){
      :root{ --bg:#0b1020; --surface:#0f162d; --text:#e5e7eb; --muted:#94a3b8;
             --brand:#60a5fa; --brand-600:#60a5fa; --brand-700:#3b82f6; --ring:rgba(96,165,250,.25);
             --shadow:0 10px 25px rgba(0,0,0,.35); --chip:#0f1a37; }
    }
    *{box-sizing:border-box}
    html,body{height:100%}
    body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,Segoe UI,Roboto,Arial}

    /* ===== Header (same as dashboard) ===== */
    .app-header{
      position:fixed; inset:0 0 auto 0; height:var(--header-h);
      backdrop-filter:saturate(120%) blur(6px);
      background:color-mix(in oklab, var(--surface) 88%, transparent);
      border-bottom:1px solid color-mix(in oklab, var(--text) 12%, transparent);
      display:flex; align-items:center; justify-content:space-between; padding:0 20px; z-index:50;
    }
    .brand{display:flex; gap:12px; align-items:center}
    .brand img{height:42px; border-radius:8px; box-shadow:var(--shadow)}
    .brand-title{font-size:20px; font-weight:800}
    .header-actions{display:flex; gap:10px; align-items:center}
    .chip-top{padding:6px 10px; border-radius:999px; font-size:12px; color:var(--muted);
      border:1px dashed color-mix(in oklab, var(--text) 18%, transparent)}

    /* ===== Sidebar ===== */
    .sidebar{
      position:fixed; top:var(--header-h); left:0; bottom:0; width:var(--sidebar-w);
      transition:width .25s ease; padding:18px 12px; background:var(--surface);
      border-right:1px solid color-mix(in oklab, var(--text) 12%, transparent); z-index:40;
    }
    .sidebar.collapsed{ width:var(--sidebar-w-collapsed) }
    .floating-toggle{
      position:absolute; right:-14px; top:14px; width:36px; height:36px; display:grid; place-items:center;
      border-radius:999px; background:var(--brand-600); color:#fff; border:none; cursor:pointer;
      box-shadow:0 6px 18px rgba(37,99,235,.35);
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

    /* ===== Main (push below header!) ===== */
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

    /* ===== Position card ===== */
    .pos-card{
      background:var(--surface); border-radius:var(--radius-lg); box-shadow:var(--shadow);
      padding:18px; margin:18px 0 26px; border:1px solid color-mix(in oklab, var(--text) 10%, transparent);
    }
    .pos-header{
      display:flex; justify-content:space-between; align-items:center; gap:12px; margin:6px 2px 14px;
    }
    .pos-name{ display:flex; align-items:center; gap:10px; font-weight:800; font-size:26px }
    .pos-name .bar{ width:6px; height:22px; background:var(--brand); border-radius:3px }
    .pos-metrics{ display:flex; align-items:center; gap:10px; flex-wrap:wrap }
    .chip{
      background:var(--chip); border:1px solid color-mix(in oklab, var(--brand) 18%, transparent);
      color:var(--text); border-radius:999px; padding:6px 12px; font-size:13px; font-weight:800;
    }
    .chip.win{ background:color-mix(in oklab, var(--winner) 15%, var(--surface)); color:var(--winner); border-color: color-mix(in oklab, var(--winner) 35%, var(--surface)); }

    .cand{ background:#f3fff8; border:1px solid #d9f5e8; border-radius:12px; padding:12px 14px; margin:10px 0 14px }
    .cand.winner{ border-color:#bff2dc; background:#f3fff9 }
    .cand-top{ display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:8px }
    .cand-name{ font-weight:800; font-size:18px; color:#123; display:flex; align-items:center; gap:8px }
    .medal{ font-size:18px }
    .cand-nums{ display:flex; align-items:center; gap:10px }
    .count{ font-weight:900 }
    .pct{ font-weight:800; color:var(--muted) }

    .bar-wrap{ width:100%; height:12px; background:#edf2ff; border-radius:999px; overflow:hidden; border:1px solid #e3e8ff }
    .bar{ height:100%; width:0%; background:linear-gradient(90deg, #3b82f6, #06b6d4); border-radius:999px; transition:width .5s ease }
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

  <!-- Sidebar (same links/icons as dashboard) -->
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
      <h1 class="h1">📊 Election Results</h1>
      <p class="sub">Live tally by position with winners highlighted.</p>
    </div>

    <?php if (empty($byPosition)): ?>
      <div class="cand">No candidates or votes to display yet.</div>
    <?php else: ?>
      <?php foreach ($byPosition as $position => $bundle): ?>
        <?php
          $total = (int)$bundle['total'];
          $max   = (int)$bundle['max'];
          $rows  = $bundle['rows'];

          // winners (ties supported)
          $winners = [];
          foreach ($rows as $r) {
            if ($r['votes'] === $max && $max > 0) { $winners[] = $r['name']; }
          }
          $winnerLabel = empty($winners) ? 'No votes yet' : implode(', ', $winners);
        ?>
        <section class="pos-card">
          <div class="pos-header">
            <div class="pos-name">
              <div class="bar"></div>
              <span><?= htmlspecialchars($position ?: 'Uncategorized') ?></span>
            </div>
            <div class="pos-metrics">
              <span class="chip">Total votes: <b><?= $total ?></b></span>
              <span class="chip win">Winner<?= count($winners)>1 ? 's' : '' ?>: <b><?= htmlspecialchars($winnerLabel) ?></b> 🏆</span>
            </div>
          </div>

          <?php foreach ($rows as $r): ?>
            <?php
              $votes = (int)$r['votes'];
              $pct   = $total > 0 ? round(($votes / $total) * 100) : 0;
              $isWin = ($votes === $max && $votes > 0);
            ?>
            <div class="cand <?= $isWin ? 'winner' : '' ?>">
              <div class="cand-top">
                <div class="cand-name">
                  <?= htmlspecialchars($r['name']) ?>
                  <?php if ($isWin): ?><span class="medal">🏆</span><?php endif; ?>
                </div>
                <div class="cand-nums">
                  <span class="count"><?= $votes ?></span>
                  <span class="pct"><?= $pct ?>%</span>
                </div>
              </div>
              <div class="bar-wrap">
                <div class="bar" style="width: <?= $pct ?>%"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>

  <script>
    // Sidebar toggle + persist (same as dashboard)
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
  </script>
</body>
</html>

