<?php
include("dbcon.php");
session_start();

/* ---------- Query: group by candidate, sorted by position first ---------- */
$query = "
   SELECT 
       c.candidate_id, 
       CONCAT(c.firstname, ' ', c.lastname) AS name,
       c.position AS position,
       COUNT(v.vote_id) AS total_votes
   FROM candidates c
   LEFT JOIN votes v ON c.candidate_id = v.candidate_id
   GROUP BY c.candidate_id, c.firstname, c.lastname, c.position
   ORDER BY c.position ASC, total_votes DESC, c.lastname ASC, c.firstname ASC
";
$stmt = $pdo->query($query);
if (!$stmt) die('Query failed: ' . implode(' ', $pdo->errorInfo()));

/* ---------- Reshape rows into $byPosition with totals ---------- */
$byPosition = []; // position => ['total' => int, 'rows' => [...], 'max' => int]
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $pos   = $r['position'] ?? 'Uncategorized';
    $name  = $r['name'] ?? 'Unknown';
    $votes = (int)($r['total_votes'] ?? 0);

    if (!isset($byPosition[$pos])) $byPosition[$pos] = ['total' => 0, 'rows' => [], 'max' => 0];

    $byPosition[$pos]['rows'][] = ['name' => $name, 'votes' => $votes];
    $byPosition[$pos]['total'] += $votes;
    if ($votes > $byPosition[$pos]['max']) $byPosition[$pos]['max'] = $votes;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>DigiVote • Results</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />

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

      --winner:#10b981;
    }
    *{box-sizing:border-box}
    html,body{height:100%}
    body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,Segoe UI,Roboto,Arial}

    /* ===== Header (EXACT same as dashboard) ===== */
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

    /* ===== Sidebar (EXACT same as dashboard) ===== */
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
    .nav .icon{ width:28px; text-align:center }        /* ← 28px exactly */
    .sidebar.collapsed .label{ display:none }
    .sidebar.collapsed .nav a{ justify-content:center }
    .nav a.active{ background: color-mix(in oklab, var(--brand) 14%, transparent); }

    /* ===== Floating Toggle (EXACT values) ===== */
    .floating-toggle{
      position:fixed;
      left: calc(var(--sidebar-w) - 12px);
      top: calc(var(--header-h) + 12px);
      width:36px; height:36px; display:grid; place-items:center;  /* ← 36px exactly */
      border-radius:999px; background:var(--brand-600); color:#fff; border:none; cursor:pointer;
      box-shadow:0 6px 18px rgba(37, 99, 235, .35);
      z-index:45;
      transition:left .25s ease;
    }
    .sidebar.collapsed + .floating-toggle{
      left: calc(var(--sidebar-w-collapsed) - 12px);
    }

    /* ===== Main (EXACT spacing) ===== */
    .main{
      margin-top:calc(var(--header-h) + 14px);
      margin-left:var(--sidebar-w);
      padding: 0 min(4vw,32px) 28px;
      transition:margin-left .25s ease;
      min-height:calc(100dvh - var(--header-h));
    }
    .main.expanded{ margin-left:var(--sidebar-w-collapsed) }

    /* ===== Page content ===== */
    .page-title{ display:flex; align-items:center; gap:10px; font-size:28px; font-weight:900; margin:0 0 6px }
    .page-sub{ color:var(--muted); margin:0 0 16px }

    /* Position card */
    .pos-card{
      background:var(--surface); border-radius:14px; box-shadow:var(--shadow);
      padding:18px 18px 10px; margin:18px 0 24px; border:1px solid color-mix(in oklab, var(--text) 10%, transparent);
    }
    .pos-header{ display:flex; justify-content:space-between; align-items:center; gap:12px; margin:6px 2px 14px }
    .pos-name{ display:flex; align-items:center; gap:10px; font-weight:900; font-size:24px }
    .pos-name .bar{ width:6px; height:24px; background:var(--brand); border-radius:3px }

    .metrics{ display:flex; align-items:center; gap:8px; flex-wrap:wrap }
    .chip-soft{
      background:#eef2ff; color:#1e3a8a; border-radius:999px; padding:6px 12px; font-size:12px; font-weight:800;
      border:1px solid #c7d2fe;
    }
    .chip-win{ background:#e8fff5; color:var(--winner); border:1px solid #bff2dc }

    .cand{ background:#f8fffa; border:1px solid #e8f7ee; border-radius:12px; padding:12px 14px; margin:10px 0 14px }
    .cand.winner{ border-color:#bff2dc; background:#f3fff9 }
    .cand-top{ display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:8px }
    .cand-name{ font-weight:800; font-size:18px; display:flex; align-items:center; gap:8px }
    .medal{ font-size:18px }
    .cand-nums{ display:flex; align-items:center; gap:10px }
    .count{ font-weight:900 }
    .pct{ font-weight:800; color:var(--muted) }

    .bar-wrap{ width:100%; height:12px; background:#edf2ff; border-radius:999px; overflow:hidden; border:1px solid #e3e8ff }
    .bar{ height:100%; width:0%; background:linear-gradient(90deg, #3b82f6, #06b6d4); border-radius:999px; transition:width .6s ease }

    .empty{ background:#fff; border:1px dashed #cbd5e1; border-radius:12px; padding:20px; color:#6b7280; text-align:center }
  </style>
</head>
<body>

  <!-- Header -->
  <header class="app-header">
    <div class="brand">
      <img src="../images/dowload.png" alt="STI Logo">
      <div class="brand-title">DigiVote</div>
    </div>
    <div class="header-actions"><!-- (kept empty to match your preference) --></div>
  </header>

  <!-- Sidebar -->
  <aside id="sidebar" class="sidebar">
    <nav class="nav">
      <a href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
      <a href="applicants.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
      <a href="voting.php"><span class="icon">🗳</span><span class="label">Voting</span></a>
      <a class="active" href="results.php"><span class="icon">📊</span><span class="label">Results</span></a>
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
    <h1 class="page-title">📊 Election Results</h1>
    <p class="page-sub">Live tally by position with winners highlighted.</p>

    <?php if (empty($byPosition)): ?>
      <div class="empty">No candidates or votes to display yet.</div>
    <?php else: ?>
      <?php foreach ($byPosition as $position => $bundle): ?>
        <?php
          $total = (int)$bundle['total'];
          $max   = (int)$bundle['max'];
          $rows  = $bundle['rows'];

          $topVotes = $max;
          $winners = [];
          foreach ($rows as $r) if ((int)$r['votes'] === $topVotes && $topVotes > 0) $winners[] = $r['name'];
          $winnerLabel = empty($winners) ? 'No votes yet' : implode(', ', $winners);
        ?>
        <section class="pos-card">
          <div class="pos-header">
            <div class="pos-name">
              <div class="bar"></div>
              <span><?= htmlspecialchars($position ?: 'Uncategorized') ?></span>
            </div>
            <div class="metrics">
              <span class="chip-soft">Total votes in this position: <b><?= $total ?></b></span>
              <span class="chip-soft chip-win">Winner<?= count($winners) > 1 ? 's' : '' ?>: <b><?= htmlspecialchars($winnerLabel) ?></b> 🏆</span>
            </div>
          </div>

          <?php foreach ($rows as $r): ?>
            <?php
              $votes = (int)$r['votes'];
              $pct   = ($total > 0) ? round(($votes / $total) * 100) : 0;
              $isWin = ($votes === $topVotes && $votes > 0);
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
              <div class="bar-wrap"><div class="bar" style="width: <?= $pct ?>%"></div></div>
            </div>
          <?php endforeach; ?>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>

  <script>
    // Sidebar collapse persistence (EXACT same as dashboard)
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



