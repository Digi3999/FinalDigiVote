<?php
/* admin/archive_results.php — Archived Results using the SAME dashboard header + sidebar + floating toggle */
session_start();
require_once 'dbcon.php';

/* ---------- Fetch archived results grouped by position ---------- */
try {
  $sql = "
    SELECT 
      ar.candidate_id,
      CONCAT(c.firstname, ' ', c.lastname) AS name,
      ar.position,
      ar.total_votes
    FROM archive_results ar
    JOIN candidates c ON ar.candidate_id = c.candidate_id
    ORDER BY ar.position, ar.total_votes DESC
  ";
  $stmt = $pdo->query($sql);
} catch (Throwable $e) {
  $stmt = new ArrayObject([]); // fallback
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>DigiVote • Archived Results</title>

<!-- Inter font (same as dashboard) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

<style>
  :root{
    /* === Exact shell variables from dashboard === */
    --bg:#f6f7fb; --surface:#ffffff; --text:#0f172a; --muted:#6b7280;
    --brand:#2563eb; --brand-600:#2563eb;
    --ring:rgba(37,99,235,.25);
    --shadow:0 10px 25px rgba(2,6,23,.06);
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
  .nav a.active{ background:#eef2ff; color:#2746e6 }
  .nav .icon{ width:28px; text-align:center }
  .sidebar.collapsed .label{ display:none }
  .sidebar.collapsed .nav a{ justify-content:center }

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

  /* ===== Page-specific styles ===== */
  h1{
    display:flex; align-items:center; gap:10px; margin:0 0 16px 0; font-size:28px;
  }
  .folder{font-size:28px}

  .section-chip{
    display:inline-block; background:var(--brand); color:#fff;
    padding:8px 12px; border-radius:10px; margin:22px 0 10px;
    box-shadow:0 6px 16px rgba(11,116,255,.18);
  }

  .table-wrap{overflow:auto}
  table{
    border-collapse:collapse; width:min(900px,100%); background:#fff;
    border:1px solid var(--line); border-radius:12px; overflow:hidden;
    box-shadow:var(--shadow); margin-bottom:18px;
  }
  th,td{padding:12px 14px; border-bottom:1px solid var(--line); text-align:left}
  th{background:#f9fafb; color:#111827}
  tr:last-child td{border-bottom:0}

  .winner{background:#fff7e6 !important; font-weight:700}
  .muted{color:var(--muted)}
  .empty{color:#64748b; font-style:italic; margin-top:8px}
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

<!-- ===== Sidebar (full nav; Archive active) ===== -->
<aside id="sidebar" class="sidebar" aria-label="Navigation">
  <nav class="nav">
    <a href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
    <a href="applicants.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
    <a href="voting.php"><span class="icon">🗳</span><span class="label">Voting</span></a>
    <a href="results.php"><span class="icon">📊</span><span class="label">Results</span></a>
    <a href="set_date.php"><span class="icon">🗓</span><span class="label">Set Time & Date</span></a>
    <a href="admin_statistics.php"><span class="icon">📈</span><span class="label">Statistics</span></a>
    <a href="admin_helpdesk.php"><span class="icon">❓</span><span class="label">Helpdesk</span></a>
    <a href="about.php"><span class="icon">ℹ️</span><span class="label">About</span></a>
    <a href="add_user.php"><span class="icon">➕</span><span class="label">Add User</span></a>
    <a class="active" href="archive_results.php"><span class="icon">📁</span><span class="label">Archive Results</span></a>
    <a href="logout.php"><span class="icon">➡️</span><span class="label">Logout</span></a>
  </nav>
</aside>

<!-- ===== Floating Toggle ===== -->
<button id="sidebarToggle" class="floating-toggle" aria-label="Toggle sidebar">☰</button>

<!-- ===== Main Content ===== -->
<main id="main" class="main">
  <h1><span class="folder">📁</span>Archived Results</h1>

  <?php
  $hasRows = ($stmt instanceof PDOStatement) ? ($stmt->rowCount() > 0) : false;

  if (!$hasRows): ?>
    <p class="empty">No archived results available.</p>
  <?php
  else:
    $current = null;
    $firstRow = true;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
      if ($current !== $row['position']) {
        if ($current !== null) echo "</tbody></table></div>";
        $current   = $row['position'];
        $firstRow  = true;
        echo '<div class="section-chip">'.htmlspecialchars($current).'</div>';
        echo '<div class="table-wrap"><table><thead><tr><th>Candidate</th><th>Total Votes</th></tr></thead><tbody>';
      }
      $cls = $firstRow ? 'winner' : '';
  ?>
      <tr class="<?= $cls ?>">
        <td><?= htmlspecialchars($row['name']) ?></td>
        <td><?= (int)$row['total_votes'] ?></td>
      </tr>
  <?php
      $firstRow = false;
    endwhile;

    if ($current !== null) echo "</tbody></table></div>";
  endif;
  ?>
</main>

<script>
  // === Same collapse persistence as dashboard ===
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

