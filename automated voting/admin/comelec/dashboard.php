<?php
session_start();
require '../dbcon.php';

$election = $pdo->query('SELECT * FROM election_schedule ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$application = $pdo->query('SELECT * FROM application_schedule ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);

/* ---- Compute election status ---- */
$bannerTitle = "No election schedule.";
$tone        = "tone-neutral";
if ($election) {
  $startDT = strtotime($election['start_date'].' '.$election['start_time']);
  $endDT   = strtotime($election['end_date'].' '.$election['end_time']);
  $now     = time();

  if ($now < $startDT) { $bannerTitle = "Voting not yet open"; $tone = "tone-soon"; }
  elseif ($now > $endDT){ $bannerTitle = "Voting is closed";   $tone = "tone-closed"; }
  else { $bannerTitle = "Voting is open";                       $tone = "tone-open"; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>DigiVote • Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>
  :root{
    --bg:#f5f7fb; --surface:#fff; --text:#0f172a; --muted:#64748b;
    --brand:#2563eb; --brand-700:#1d4ed8; --ok:#16a34a; --warn:#d97706; --danger:#dc2626;
    --ring:rgba(37,99,235,.2); --shadow:0 10px 24px rgba(2,6,23,.08);
    --radius:16px; --sidebar:240px; --sidebar-collapsed:80px; --header:64px;
    --divider:1px solid rgba(15,23,42,.08);
  }
  @media (prefers-color-scheme:dark){
    :root{
      --bg:#0b1020; --surface:#0f162d; --text:#e5e7eb; --muted:#94a3b8;
      --brand:#60a5fa; --brand-700:#3b82f6; --shadow:0 12px 28px rgba(0,0,0,.35);
      --divider:1px solid rgba(148,163,184,.18);
    }
  }
  *{box-sizing:border-box}
  body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial}

  /* Header */
  .topbar{
    position:fixed; inset:0 0 auto 0; height:var(--header);
    background:var(--surface); border-bottom:var(--divider);
    display:flex; align-items:center; justify-content:space-between;
    padding:0 16px; z-index:50;
  }
  .brand{display:flex; align-items:center; gap:12px;}
  .brand img{height:40px; border-radius:8px; box-shadow:var(--shadow)}
  .brand .title{font-size:20px; font-weight:800}
  .actions{display:flex; align-items:center; gap:16px}
  .toggle{
    width:38px; height:38px; border-radius:12px; border:none; cursor:pointer;
    background:var(--brand); color:#fff; font-size:18px; box-shadow:0 10px 22px var(--ring);
  }

  /* Avatar button (no dropdown) */
  .avatar-btn{
    width:36px; height:36px; border-radius:50%;
    background:#e2e8f0; color:#334155; display:grid; place-items:center;
    font-weight:800; cursor:pointer; border:none;
  }
  .avatar-btn:focus{ outline:3px solid var(--ring); }

  /* Sidebar */
  .sidebar{
    position:fixed; top:var(--header); left:0; bottom:0; width:var(--sidebar);
    background:var(--surface); border-right:var(--divider);
    transition:width .25s ease; z-index:40; padding:14px 10px;
  }
  .sidebar.collapsed{ width:var(--sidebar-collapsed); }
  .logo-lg{display:block; margin:6px auto 14px; width:82px}
  .nav{display:flex; flex-direction:column; gap:6px; margin-top:6px;}
  .nav a{
    text-decoration:none; color:var(--text); font-weight:600;
    display:flex; align-items:center; gap:12px;
    padding:10px 12px; border-radius:12px;
  }
  .nav a:hover{ background: color-mix(in oklab, var(--brand) 12%, transparent); }
  .nav a.active{ background: color-mix(in oklab, var(--brand) 18%, transparent); outline:2px solid var(--ring); }
  .nav .ico{width:26px; text-align:center}
  .nav .lbl{white-space:nowrap}
  .sidebar.collapsed .lbl{display:none}
  .sidebar.collapsed .nav a{ justify-content:center }

  /* Main */
  .main{ margin-top:var(--header); margin-left:var(--sidebar); transition: margin-left .25s ease; padding:20px; }
  .main.expanded{ margin-left:var(--sidebar-collapsed); }
  .container{ max-width:1100px; margin:0 auto; }

  /* Banner */
  .banner{
    background:var(--surface); border:var(--divider); border-radius:18px;
    box-shadow:var(--shadow); padding:20px 22px; margin-bottom:18px;
  }
  .banner .big{ font-size:28px; font-weight:800; margin:0 0 6px; }
  .banner .desc{ color:var(--muted); margin:0 0 8px; }
  .meta{ color:var(--muted); display:flex; gap:16px; flex-wrap:wrap; font-size:14px}
  .tone-open   .big{ color:var(--ok) }
  .tone-soon   .big{ color:var(--warn) }
  .tone-closed .big{ color:var(--danger) }
</style>
</head>
<body>

<header class="topbar">
  <div class="brand">
    <button class="toggle" id="toggle">☰</button>
    <img src="../../images/dowload.png" alt="STI">
    <div class="title">DigiVote</div>
  </div>
  <div class="actions">
    <!-- 👤 Click function (no dropdown, no anchor) -->
    <button type="button" id="profileBtn" class="avatar-btn" title="My Profile">👤</button>
  </div>
</header>

<aside id="sidebar" class="sidebar">
  
  <nav class="nav">
    <a href="dashboard.php" class="active"><span class="ico">🏠</span><span class="lbl">Home</span></a>
    <a href="applicant.php"><span class="ico">👥</span><span class="lbl">Applicants</span></a>
    <a href="voters.php"><span class="ico">➕</span><span class="lbl">Add Voters</span></a>
    <a href="../logout.php"><span class="ico">↪️</span><span class="lbl">Logout</span></a>
  </nav>
</aside>

<main id="main" class="main">
  <div class="container">
    <section class="banner <?= htmlspecialchars($tone) ?>">
      <h2 class="big">Welcome to DigiVote!</h2>
      <p class="desc">DigiVote is an online voting system for STI College.</p>

      <?php if ($election): ?>
        <div class="meta">
          <div><strong>Status:</strong> <?= htmlspecialchars($bannerTitle) ?></div>
          <div><strong>Start:</strong>
            <?= date('F j, Y • g:i A', strtotime($election['start_date'].' '.$election['start_time'])) ?>
          </div>
          <div><strong>End:</strong>
            <?= date('F j, Y • g:i A', strtotime($election['end_date'].' '.$election['end_time'])) ?>
          </div>
        </div>
      <?php else: ?>
        <div class="meta"><strong>Status:</strong> No election schedule.</div>
      <?php endif; ?>
    </section>
  </div>
</main>

<script>
  // Sidebar collapse with persistence
  const sidebar = document.getElementById('sidebar');
  const main    = document.getElementById('main');
  const toggle  = document.getElementById('toggle');
  function applyState(collapsed){
    sidebar.classList.toggle('collapsed', collapsed);
    main.classList.toggle('expanded', collapsed);
  }
  toggle.addEventListener('click', () => {
    const collapsed = !sidebar.classList.contains('collapsed');
    applyState(collapsed);
    try{ localStorage.setItem('dv.admin.sidebar','' + (collapsed?1:0)); }catch(e){}
  });
  (function restore(){
    try{ applyState(localStorage.getItem('dv.admin.sidebar')==='1'); }catch(e){}
  })();

  // 👤 Profile button click function (no anchor/action)
  document.getElementById('profileBtn').addEventListener('click', function () {
    // put any JS you want here; default: navigate to profile page
    window.location.href = 'profile.php';
  });
</script>
</body>
</html>

