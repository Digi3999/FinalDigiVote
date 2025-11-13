<?php
// candidate_info.php — unified with dashboard layout
session_start();
require_once 'admin/dbcon.php';

// (optional) protect page like dashboard
// if (!isset($_SESSION['voters_id'])) { header("Location: login.php"); exit(); }

/**
 * Build approval clause dynamically (same as prior fix;
 * safe even if you don't have any approval column).
 */
function buildApprovedClause(PDO $pdo): string {
    try {
        $cands = ['approved','is_approved','approval','status','application_status'];
        $placeholders = implode(',', array_fill(0, count($cands), '?'));
        $stmt = $pdo->prepare("
            SELECT COLUMN_NAME
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME   = 'candidates'
              AND COLUMN_NAME  IN ($placeholders)
        ");
        $stmt->execute($cands);
        $existing = array_map(fn($r) => strtolower($r['COLUMN_NAME']), $stmt->fetchAll(PDO::FETCH_ASSOC));
        $existing = array_flip($existing);
        if (isset($existing['approved']))            return " AND approved = 1 ";
        if (isset($existing['is_approved']))         return " AND is_approved = 1 ";
        if (isset($existing['approval']))            return " AND approval = 1 ";
        if (isset($existing['status']))              return " AND LOWER(status) = 'approved' ";
        if (isset($existing['application_status']))  return " AND LOWER(application_status) = 'approved' ";
    } catch (Throwable $e) {}
    return "";
}

/**
 * Resolve candidate photo to a real, existing web path.
 * Tries multiple folders and handles spaces / %20.
 * Falls back to an inline SVG placeholder if nothing exists.
 */
function resolveCandidateImage(?string $img): string {
    // Inline SVG placeholder (always exists)
    $placeholder = 'data:image/svg+xml;utf8,' . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="480" viewBox="0 0 800 480">
           <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
             <stop offset="0" stop-color="#e5e7eb"/><stop offset="1" stop-color="#f3f4f6"/>
           </linearGradient></defs>
           <rect width="800" height="480" fill="url(#g)"/>
           <g fill="#9ca3af" transform="translate(0,10)">
             <circle cx="400" cy="180" r="90"/>
             <rect x="240" y="300" width="320" height="120" rx="24"/>
           </g>
           <text x="400" y="445" font-size="22" text-anchor="middle" fill="#6b7280" font-family="Arial, sans-serif">No Photo</text>
         </svg>'
    );

    if (!$img) return $placeholder;

    $baseDir = str_replace('\\','/',__DIR__);
    $docRoot = rtrim(str_replace('\\','/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');

    // Normalize incoming value and try decoded/encoded variants
    $variants = [];
    $variants[] = ltrim($img, "/\\");
    $variants[] = urldecode($variants[0]);
    $variants[] = rawurldecode($variants[0]);

    // Where we’ll search (relative to this file)
    $dirs = [
        '',                    // if DB already stores a relative subpath next to this file
        'admin/comelec',
        'admin/uploads',
        'admin/comelec/uploads',
        'uploads',
        'uploads/candidates',
        'images',
        'images/candidates',
    ];

    foreach ($dirs as $d) {
        foreach ($variants as $name) {
            // If DB stored a path with folders, keep them; otherwise join folder + filename
            $candidateRel = $d ? ($d.'/'.basename($name)) : $name;
            $abs = $baseDir . '/' . $candidateRel;
            $abs = str_replace('\\','/',$abs);

            if (file_exists($abs) && is_file($abs)) {
                // Convert absolute path to a web path
                $web = $abs;
                if ($docRoot && strpos($web, $docRoot) === 0) {
                    $web = substr($web, strlen($docRoot)); // make it relative to document root
                } else {
                    // fallback: make it relative to current script directory
                    $web = str_replace($baseDir, '', $web);
                }
                $web = str_replace('\\','/',$web);
                // Ensure leading slash
                if ($web === '' || $web[0] !== '/') $web = '/'.$web;
                // Encode only the filename part to preserve slashes
                $parts = array_map('rawurlencode', array_map('urldecode', explode('/', ltrim($web,'/'))));
                return '/'.implode('/', $parts);
            }
        }
    }

    // Nothing found — return placeholder
    return $placeholder;
}

// ------- FILTERS & DATA -------
$APPROVED_CLAUSE = buildApprovedClause($pdo);

$type   = $_GET['type']   ?? 'Normal';
$search = trim($_GET['search'] ?? '');

if ($type === 'Partylist') {
    $stmt = $search
        ? $pdo->prepare("
            SELECT DISTINCT partylist
            FROM candidates
            WHERE type='Partylist' {$APPROVED_CLAUSE}
              AND (firstname LIKE :s OR lastname LIKE :s OR position LIKE :s OR partylist LIKE :s)
            ORDER BY partylist ASC
        ")
        : $pdo->query("
            SELECT DISTINCT partylist
            FROM candidates
            WHERE type='Partylist' {$APPROVED_CLAUSE}
            ORDER BY partylist ASC
        ");
    if ($search) $stmt->execute(['s' => "%$search%"]);
    $groups = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $data = [];
    foreach ($groups as $plist) {
        $stmt = $pdo->prepare("
            SELECT *
            FROM candidates
            WHERE partylist=:p
              AND type='Partylist' {$APPROVED_CLAUSE}
              AND (:s='' OR firstname LIKE :s OR lastname LIKE :s OR position LIKE :s OR partylist LIKE :s)
            ORDER BY FIELD(position,'President','Vice President','Secretary','Treasurer','Auditor','P.I.O')
        ");
        $stmt->execute(['p'=>$plist, 's'=>"%$search%"]);
        $data[$plist] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    $stmt = $search
        ? $pdo->prepare("
            SELECT DISTINCT position
            FROM candidates
            WHERE type='Normal' {$APPROVED_CLAUSE}
              AND (firstname LIKE :s OR lastname LIKE :s OR position LIKE :s)
            ORDER BY FIELD(position,'President','Vice President','Secretary','Treasurer','Auditor','P.I.O')
        ")
        : $pdo->query("
            SELECT DISTINCT position
            FROM candidates
            WHERE type='Normal' {$APPROVED_CLAUSE}
            ORDER BY FIELD(position,'President','Vice President','Secretary','Treasurer','Auditor','P.I.O')
        ");
    if ($search) $stmt->execute(['s'=>"%$search%"]);
    $groups = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $data = [];
    foreach ($groups as $pos) {
        $stmt = $pdo->prepare("
            SELECT *
            FROM candidates
            WHERE position=:p
              AND type='Normal' {$APPROVED_CLAUSE}
              AND (:s='' OR firstname LIKE :s OR lastname LIKE :s OR position LIKE :s)
            ORDER BY lastname ASC
        ");
        $stmt->execute(['p'=>$pos, 's'=>"%$search%"]);
        $data[$pos] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>DigiVote • Candidate Info</title>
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
    }
    @media (prefers-color-scheme: dark){
      :root{ --bg:#0b1020; --surface:#0f162d; --text:#e5e7eb; --muted:#94a3b8;
             --brand:#60a5fa; --brand-600:#60a5fa; --brand-700:#3b82f6; --ring:rgba(96,165,250,.25);
             --shadow:0 10px 25px rgba(0,0,0,.35);}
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
    .chip{padding:6px 10px; border-radius:999px; font-size:12px; color:var(--muted);
      border:1px dashed color-mix(in oklab, var(--text) 18%, transparent)}

    /* ===== Sidebar (same as dashboard) ===== */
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

    /* ===== Main ===== */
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

    .toolbar{ display:flex; gap:12px; flex-wrap:wrap; align-items:center; margin:18px 0 22px }
    .seg{
      display:inline-flex; border:1px solid color-mix(in oklab, var(--text) 12%, transparent);
      border-radius:12px; overflow:hidden; background:var(--surface)
    }
    .seg label{
      display:inline-flex; align-items:center; gap:8px;
      padding:8px 14px; cursor:pointer; font-weight:700; color:var(--muted); user-select:none;
    }
    .seg input{ position:absolute; opacity:0; pointer-events:none }
    .seg input:checked + span{ color:#fff; background:var(--brand-600) }

    .search{ display:flex; gap:8px; align-items:center }
    .input{
      height:40px; padding:0 12px; border:1px solid color-mix(in oklab, var(--text) 12%, transparent);
      border-radius:10px; background:var(--surface); color:var(--text)
    }
    .btn{
      height:40px; padding:0 14px; border-radius:10px; border:none; font-weight:800; color:#fff;
      background:var(--brand-600); box-shadow:0 10px 20px var(--ring); cursor:pointer
    }
    .btn.secondary{ background:#9ca3af }
    .btn:active{ transform:translateY(1px) }

    .section{ margin:22px 0 8px }
    .section-title{ display:flex; align-items:center; gap:10px; font-weight:800; font-size:20px }
    .section-title .bar{ width:6px; height:22px; background:var(--brand); border-radius:3px }
    .grid{ display:grid; grid-template-columns: repeat(12, 1fr); gap:16px; }
    .cand{ grid-column: span 12; background:var(--surface); border:1px solid color-mix(in oklab, var(--text) 10%, transparent);
           border-radius:16px; box-shadow:var(--shadow); overflow:hidden }
    .photo{ width:100%; height:220px; object-fit:cover; display:block }
    .pad{ padding:14px 16px }
    .name{ font-weight:800; color:var(--brand); margin:2px 0 6px }
    .meta{ color:var(--muted); font-size:14px; line-height:1.5 }
    .platform{ margin-top:10px; background:color-mix(in oklab, var(--brand) 8%, var(--surface));
               border:1px solid color-mix(in oklab, var(--brand) 16%, transparent); border-radius:10px; padding:10px; font-size:14px }
    .platform b{ color:var(--brand) }

    @media (min-width: 680px){ .cand{ grid-column: span 6 } }
    @media (min-width: 1040px){ .cand{ grid-column: span 4 } }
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

  <!-- Sidebar -->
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
      <h1 class="h1">👤 Candidate Information</h1>
    </div>

    <form class="toolbar" method="GET" id="filterForm">
      <div class="seg" role="tablist" aria-label="Candidate type">
        <label role="tab" aria-selected="<?= $type==='Normal' ? 'true':'false' ?>">
          <input type="radio" name="type" value="Normal" <?= $type==='Normal'?'checked':''?>>
          <span>Normal</span>
        </label>
        <label role="tab" aria-selected="<?= $type==='Partylist' ? 'true':'false' ?>">
          <input type="radio" name="type" value="Partylist" <?= $type==='Partylist'?'checked':''?>>
          <span>Partylist</span>
        </label>
      </div>

      <div class="search">
        <input class="input" type="text" name="search" placeholder="Search candidate, position, or partylist…" value="<?= htmlspecialchars($search) ?>" />
        <button class="btn" type="submit">Search</button>
        <?php if($search): ?>
          <a class="btn secondary" href="?type=<?= urlencode($type) ?>">Reset</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if (empty($data)): ?>
      <div class="platform">No candidates found for <b>"<?= htmlspecialchars($search) ?>"</b> in <b><?= htmlspecialchars($type) ?></b> category.</div>
    <?php else: ?>
      <?php foreach ($data as $group => $cands): ?>
        <section class="section">
          <div class="section-title">
            <div class="bar"></div>
            <span><?= htmlspecialchars(strtoupper($group ?: 'INDEPENDENT')) ?></span>
          </div>
          <div class="grid">
            <?php foreach ($cands as $c): ?>
              <article class="cand">
                <img class="photo" src="<?= htmlspecialchars(resolveCandidateImage($c['img'] ?? null)) ?>" alt="Photo" loading="lazy">
                <div class="pad">
                  <div class="name"><?= htmlspecialchars($c['firstname'].' '.$c['lastname']) ?></div>
                  <div class="meta">
                    <?= htmlspecialchars($c['position'] ?? '') ?>
                    <?php if (!empty($c['year_level'])): ?> • <?= htmlspecialchars($c['year_level']) ?><?php endif; ?>
                    <?php if (!empty($c['gender'])): ?> • <?= htmlspecialchars($c['gender']) ?><?php endif; ?>
                    <?php if (!empty($c['partylist'])): ?> • <?= htmlspecialchars($c['partylist']) ?><?php endif; ?>
                  </div>
                  <div class="platform">
                    <b>Platform</b><br>
                    <?= htmlspecialchars($c['platform'] ?? 'Dedicated to serve with honesty, transparency, and unity.') ?>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>

  <script>
    // Sidebar toggle with persistence (unchanged)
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

    // Auto-submit when switching Normal / Partylist
    document.querySelectorAll('input[name="type"]').forEach(r => {
      r.addEventListener('change', () => {
        document.getElementById('filterForm').submit();
      });
    });
  </script>
</body>
</html>


