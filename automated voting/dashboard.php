<?php
// index.php (modern UI)
session_start();
require_once 'admin/dbcon.php'; // must define $pdo

// === SCHEDULES ===
$election    = $pdo->query('SELECT * FROM election_schedule ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$application = $pdo->query('SELECT * FROM application_schedule ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);

// === AUTH ===
if (!isset($_SESSION['voters_id'])) {
  header("Location: login.php");
  exit();
}

// === VOTER STATUS ===
$voter_id = $_SESSION['voters_id'];
try {
  $stmt = $pdo->prepare("SELECT status FROM voters WHERE voters_id = ?");
  $stmt->execute([$voter_id]);
  $voter = $stmt->fetch(PDO::FETCH_ASSOC);
  $voter_status = $voter ? $voter['status'] : '';
} catch (PDOException $e) {
  die("Error fetching voter status: " . $e->getMessage());
}

// === ELECTION STATUS COLORS ===
$bannerTitle = "No election schedule.";
$bannerTone  = "tone-neutral";
if ($election) {
  $startDateTime = strtotime($election['start_date'] . ' ' . $election['start_time']);
  $endDateTime   = strtotime($election['end_date']   . ' ' . $election['end_time']);
  $now           = time();

  if ($now > $endDateTime) {
    $bannerTitle = "Voting is Closed!";
    $bannerTone  = "tone-danger";
  } elseif ($now < $startDateTime) {
    $bannerTitle = "Voting has not started yet.";
    $bannerTone  = "tone-warning";
  } else {
    $bannerTitle = "Voting is Open!";
    $bannerTone  = "tone-success";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>DigiVote</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />

  <!-- Google Font (optional) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
    :root{
      --bg: #f6f7fb;
      --surface: #ffffff;
      --text: #0f172a;          /* slate-900 */
      --muted: #6b7280;         /* gray-500 */
      --brand: #2563eb;         /* blue-600 */
      --brand-600: #2563eb;
      --brand-700: #1d4ed8;
      --ring: rgba(37, 99, 235, .25);

      --success: #16a34a;
      --warning: #d97706;
      --danger:  #dc2626;

      --shadow: 0 10px 25px rgba(2, 6, 23, .06);
      --radius-lg: 16px;
      --radius-md: 12px;
      --radius-sm: 10px;
      --sidebar-w: 260px;
      --sidebar-w-collapsed: 78px;
      --header-h: 64px;
    }

    @media (prefers-color-scheme: dark){
      :root{
        --bg: #0b1020;
        --surface: #0f162d;
        --text: #e5e7eb;
        --muted: #94a3b8;
        --brand: #60a5fa;
        --brand-600: #60a5fa;
        --brand-700: #3b82f6;
        --ring: rgba(96, 165, 250, .25);

        --shadow: 0 10px 25px rgba(0,0,0,.35);
      }
    }

    *{ box-sizing: border-box; }
    html,body{ height:100%; }
    body{
      margin:0;
      font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, "Apple Color Emoji","Segoe UI Emoji";
      background: var(--bg);
      color: var(--text);
    }

    /* ===== Header ===== */
    .app-header{
      position: fixed; inset: 0 0 auto 0;
      height: var(--header-h);
      backdrop-filter: saturate(120%) blur(6px);
      background: color-mix(in oklab, var(--surface) 88%, transparent);
      border-bottom: 1px solid color-mix(in oklab, var(--text) 12%, transparent);
      display:flex; align-items:center; justify-content:space-between;
      padding: 0 20px;
      z-index: 50;
    }
    .brand{
      display:flex; gap:12px; align-items:center;
    }
    .brand img{
      height:42px; width:auto; border-radius:8px;
      box-shadow: var(--shadow);
    }
    .brand-title{
      font-size: 20px; font-weight: 700; letter-spacing:.2px;
    }
    .header-actions{ display:flex; gap:10px; align-items:center; }
    .chip{
      padding:6px 10px; border-radius: 999px; font-size: 12px; color: var(--muted);
      border:1px dashed color-mix(in oklab, var(--text) 18%, transparent);
    }

    /* ===== Sidebar ===== */
    .sidebar{
      position: fixed; top: var(--header-h); left: 0; bottom: 0;
      width: var(--sidebar-w);
      transition: width .25s ease;
      padding: 18px 12px 16px 12px;
      border-right:1px solid color-mix(in oklab, var(--text) 12%, transparent);
      background: var(--surface);
      z-index: 40;
    }
    .sidebar.collapsed{ width: var(--sidebar-w-collapsed); }

    .floating-toggle{
      position: absolute;
      right:-14px; top: 14px;
      width: 36px; height: 36px;
      display:grid; place-items:center;
      border-radius: 999px;
      background: var(--brand-600);
      color: white; border: none; cursor: pointer;
      box-shadow: 0 6px 18px rgba(37, 99, 235, .35);
    }
    .floating-toggle:active{ transform: translateY(1px); }

    .nav{
      margin-top: 46px;
      display:flex; flex-direction:column; gap:6px;
    }
    .nav a{
      text-decoration:none; color: var(--text);
      display:flex; align-items:center; gap:12px;
      padding: 10px 12px;
      border-radius: 12px;
      font-weight: 500;
      transition: background .2s, transform .04s;
    }
    .nav a:hover{
      background: color-mix(in oklab, var(--brand) 12%, transparent);
    }
    .nav .icon{ width:28px; text-align:center; opacity:.95; }
    .nav .label{ white-space: nowrap; }

    /* Collapse labels but keep tooltips via title attr */
    .sidebar.collapsed .label{ display:none; }
    .sidebar.collapsed .nav a{ justify-content:center; }
    .sidebar.collapsed .floating-toggle{ right:-18px; } /* keep it visible */

    /* ===== Main ===== */
    .main{
      padding: 26px min(4vw, 32px);
      margin-left: var(--sidebar-w);
      margin-top: calc(var(--header-h) + 6px);
      transition: margin-left .25s ease;
      min-height: calc(100dvh - var(--header-h));
    }
    .main.expanded{ margin-left: var(--sidebar-w-collapsed); }

    .h1{
      font-size: clamp(24px, 2.2vw, 32px);
      font-weight: 800;
      letter-spacing: .2px;
      margin: 2px 0 10px 0;
    }
    .sub{
      color: var(--muted);
      margin-bottom: 18px;
    }

    /* ===== Banner ===== */
    .banner{
      border-radius: 18px;
      padding: 18px 22px;
      box-shadow: var(--shadow);
      background: linear-gradient(160deg, color-mix(in oklab, var(--brand) 16%, var(--surface)) 0%, var(--surface) 100%);
      border: 1px solid color-mix(in oklab, var(--brand) 22%, transparent);
      margin: 10px 0 20px 0;
    }
    .banner h2{ margin: 0 0 6px 0; font-size: clamp(18px, 1.6vw, 22px); }
    .meta{ display:flex; gap:18px; flex-wrap: wrap; color: var(--muted); }
    .meta b{ color: var(--text); }

    /* tone utilities (title color) */
    .tone-success h2{ color: var(--success); }
    .tone-warning h2{ color: var(--warning); }
    .tone-danger  h2{ color: var(--danger); }
    .tone-neutral h2{ color: var(--muted); }

    /* ===== Cards ===== */
    .cards{
      display: grid;
      grid-template-columns: repeat(12, 1fr);
      gap: 18px;
    }
    .card{
      grid-column: span 12;
      background: var(--surface);
      border: 1px solid color-mix(in oklab, var(--text) 10%, transparent);
      border-radius: var(--radius-lg);
      padding: 18px;
      box-shadow: var(--shadow);
      display:flex; flex-direction: column; align-items:center; text-align:center;
    }
    .card img{ width: 92px; height: 92px; object-fit: contain; margin-bottom: 8px; }
    .card h3{ margin: 6px 0 2px 0; font-size: 18px; }

    .btn{
      --btn-bg: var(--brand-600);
      display:inline-block;
      margin-top: 10px;
      padding: 10px 18px;
      border-radius: 12px;
      color:#fff; background: var(--btn-bg);
      text-decoration:none; font-weight:600;
      border: 0;
      box-shadow: 0 10px 20px var(--ring);
      transition: transform .04s ease, background .15s ease, opacity .2s ease;
    }
    .btn:hover{ background: var(--brand-700); }
    .btn:active{ transform: translateY(1px); }

    .btn.disabled, .disabled-link{
      background: #9ca3af !important;
      cursor: not-allowed; opacity:.85;
      pointer-events: none;
    }

    /* responsive columns */
    @media (min-width: 640px){ .card{ grid-column: span 6; } }
    @media (min-width: 980px){ .card{ grid-column: span 3; } }

    /* Small helper badges (optional) */
    .tag{
      font-size: 11px; padding: 4px 8px; border-radius: 999px; color: #fff;
      background: color-mix(in oklab, var(--brand) 75%, black);
      margin-left: 8px;
    }
  </style>
</head>
<body>

  <!-- Header -->
  <header class="app-header">
    <div class="brand">
      <img src="images/dowload.png" alt="STI Logo">
      <div class="brand-title">DigiVote</div>
    </div>
   <div class="header-actions">
      
      <a href="profile.php" class="profile-icon" aria-label="Profile">👤</a>
    </div>
  </header>

  <!-- Sidebar -->
  <aside id="sidebar" class="sidebar">
    <!-- Floating toggle that never disappears -->
    <button id="sidebarToggle" class="floating-toggle" title="Toggle menu" aria-label="Toggle sidebar">
      ☰
    </button>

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
    <h1 class="h1">Welcome to DigiVote!</h1>
    <div class="sub">Cast votes securely, view live results, and explore candidates.</div>

    <!-- Status Banner -->
    <section class="banner <?= htmlspecialchars($bannerTone) ?>">
      <h2><?= htmlspecialchars($bannerTitle) ?></h2>

      <?php if ($election): ?>
      <div class="meta">
        <div><b>Start:</b>
          <?= date('F j, Y', strtotime($election['start_date'])) ?>
          — <?= date('g:i A', strtotime($election['start_time'])) ?>
        </div>
        <div><b>End:</b>
          <?= date('F j, Y', strtotime($election['end_date'])) ?>
          — <?= date('g:i A', strtotime($election['end_time'])) ?>
        </div>
      </div>
      <?php endif; ?>
    </section>

    <!-- Quick Cards -->
    <section class="cards">
      <article class="card">
        <img src="assets/img/vote.png" alt="Vote Candidate">
        <h3>Vote Candidate</h3>
        <?php if ($voter_status === 'Voted'): ?>
          <a class="btn disabled" href="#" aria-disabled="true">Already Voted</a>
        <?php else: ?>
          <a class="btn" href="vote.php">Go</a>
        <?php endif; ?>
      </article>

      <article class="card">
        <img src="assets/img/result.png" alt="Results">
        <h3>Results</h3>
        <a class="btn" href="results.php">Go</a>
      </article>

      <article class="card">
        <img src="assets/img/candidate.png" alt="Candidate Info">
        <h3>Candidate Information</h3>
        <a class="btn" href="candidate_info.php">Go</a>
      </article>

      <article class="card">
        <img src="assets/img/statistic.png" alt="Statistics">
        <h3>Statistics</h3>
        <a class="btn" href="statistics.php">Go</a>
      </article>
    </section>
  </main>

  <script>
    // Sidebar: keep the toggle visible and make the layout respond
    const sidebar = document.getElementById('sidebar');
    const main    = document.getElementById('main');
    const toggler = document.getElementById('sidebarToggle');

    toggler.addEventListener('click', () => {
      sidebar.classList.toggle('collapsed');
      main.classList.toggle('expanded');

      // Persist user preference in localStorage
      try {
        const collapsed = sidebar.classList.contains('collapsed');
        localStorage.setItem('dv.sidebar.collapsed', collapsed ? '1' : '0');
      } catch (e) {}
    });

    // Restore preference on load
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

