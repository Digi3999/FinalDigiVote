<?php
require 'dbcon.php';

/* ---------- Fetch distinct filter options ---------- */
$yearLevels = $pdo->query("SELECT DISTINCT year_level FROM voters WHERE year_level <> '' ORDER BY year_level")->fetchAll(PDO::FETCH_COLUMN);
$courses    = $pdo->query("SELECT DISTINCT course     FROM voters WHERE course     <> '' ORDER BY course")->fetchAll(PDO::FETCH_COLUMN);
$sections   = $pdo->query("SELECT DISTINCT section    FROM voters WHERE section    <> '' ORDER BY section")->fetchAll(PDO::FETCH_COLUMN);

/* ---------- Read filters ---------- */
$searchName   = $_GET['search_name']   ?? '';
$filterYear   = $_GET['filter_year']   ?? '';
$filterCourse = $_GET['filter_course'] ?? '';
$filterSection= $_GET['filter_section']?? '';

/* ---------- Build query safely ---------- */
$sql    = "SELECT voters_id, id_number, firstname, lastname, voters_email, year_level, course, section, status, account FROM voters WHERE 1=1";
$params = [];

if ($searchName !== '') {
  $sql .= " AND (firstname LIKE :name OR lastname LIKE :name OR voters_email LIKE :name)";
  $params[':name'] = "%{$searchName}%";
}
if ($filterYear   !== '') { $sql .= " AND year_level = :year";   $params[':year']   = $filterYear; }
if ($filterCourse !== '') { $sql .= " AND course     = :course"; $params[':course'] = $filterCourse; }
if ($filterSection!== '') { $sql .= " AND section    = :section";$params[':section']= $filterSection; }

$sql .= " ORDER BY lastname, firstname";

$stmt   = $pdo->prepare($sql);
$stmt->execute($params);
$voters = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>DigiVote • Voting</title>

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
.header-actions{display:flex; gap:16px; align-items:center}
.profile-icon{font-size:22px; text-decoration:none; color:var(--text); transition:color .2s ease;}
.profile-icon:hover{color:var(--brand-600);}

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
  box-shadow:0 6px 18px rgba(37,99,235,.35);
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

/* ===== Page ===== */
.page-head{display:flex;align-items:end;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px}
.title{font-size:24px;font-weight:900;margin:0}
.metrics{display:flex;gap:10px;flex-wrap:wrap}
.chip{padding:6px 10px;border-radius:999px;font-size:12px;font-weight:700;border:1px solid var(--line);background:#fff;color:#334155}

/* ===== Filters ===== */
.filters{
  background:var(--surface); border:1px solid var(--line); border-radius:16px;
  box-shadow:var(--shadow); padding:14px; display:grid;
  grid-template-columns: 1fr 180px 180px 140px 120px; gap:10px;
}
@media (max-width: 1000px){ .filters{grid-template-columns:1fr 1fr} }
.input{display:flex;align-items:center;gap:8px;border:1px solid var(--line);
  border-radius:10px;background:#fff;padding:8px 10px;}
.input input,.input select{border:0;outline:0;width:100%;background:transparent;font:inherit;color:inherit;}
.clear-btn{border:1px solid var(--line);background:#fff;border-radius:10px;padding:8px 10px;cursor:pointer;font-weight:700;}

/* ===== Table ===== */
.card{margin-top:16px;background:#fff;border:1px solid var(--line);border-radius:16px;overflow:hidden;box-shadow:var(--shadow);}
.table{width:100%;border-collapse:separate;border-spacing:0}
.table thead th{background:#f8fafc;border-bottom:1px solid var(--line);padding:12px 10px;text-align:left;font-size:12px;letter-spacing:.4px;color:#475569;position:sticky;top:0;z-index:1;}
.table tbody td{padding:12px 10px;border-bottom:1px solid #f1f5f9;vertical-align:top;}
.table tbody tr:hover{background:#f9fafb}
.badge{display:inline-block;padding:4px 8px;border-radius:999px;font-size:12px;font-weight:800;letter-spacing:.2px;}
.b-ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
.b-warn{background:#fffbeb;color:#92400e;border:1px solid #fde68a}
.b-bad{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.b-neutral{background:#eef2ff;color:#1e3a8a;border:1px solid #c7d2fe}
.empty{padding:32px;text-align:center;color:var(--muted);}
</style>
</head>
<body>

<!-- Header -->
<header class="app-header">
  <div class="brand">
    <img src="../images/dowload.png" alt="STI Logo" />
    <div class="brand-title">DigiVote</div>
  </div>
  
  </div>
</header>

<!-- Sidebar -->
<aside id="sidebar" class="sidebar">
  <nav class="nav">
    <a href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
    <a href="applicants.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
    <a class="active" href="voting.php"><span class="icon">🗳</span><span class="label">Voting</span></a>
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
  <div class="page-head">
    <h1 class="title">Voters List</h1>
    <div class="metrics">
      <span class="chip">Total: <strong><?= number_format(count($voters)) ?></strong></span>
      <?php
        $uv = array_sum(array_map(fn($r)=> strtolower($r['status'])==='unvoted'?1:0, $voters));
        $av = array_sum(array_map(fn($r)=> strtolower($r['status'])==='voted'  ?1:0, $voters));
      ?>
      <span class="chip">Voted: <strong><?= $av ?></strong></span>
      <span class="chip">Unvoted: <strong><?= $uv ?></strong></span>
    </div>
  </div>

  <!-- Filters -->
  <form id="filterForm" class="filters" method="get">
    <label class="input" title="Search by name or email">
      🔎
      <input type="text" name="search_name" id="search_name" placeholder="Search name or email…" value="<?= htmlspecialchars($searchName) ?>">
    </label>

    <label class="input" title="Filter by year level">
      📚
      <select name="filter_year" id="filter_year">
        <option value="">All Year Levels</option>
        <?php foreach ($yearLevels as $year): ?>
          <option value="<?= htmlspecialchars($year) ?>" <?= $year===$filterYear?'selected':'' ?>><?= htmlspecialchars($year) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="input" title="Filter by course">
      🎓
      <select name="filter_course" id="filter_course">
        <option value="">All Courses</option>
        <?php foreach ($courses as $c): ?>
          <option value="<?= htmlspecialchars($c) ?>" <?= $c===$filterCourse?'selected':'' ?>><?= htmlspecialchars($c) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="input" title="Filter by section">
      🏷️
      <select name="filter_section" id="filter_section">
        <option value="">All Sections</option>
        <?php foreach ($sections as $s): ?>
          <option value="<?= htmlspecialchars($s) ?>" <?= $s===$filterSection?'selected':'' ?>><?= htmlspecialchars($s) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <button type="button" class="clear-btn" id="clearBtn">Clear</button>
  </form>

  <!-- Table -->
  <section class="card">
    <?php if (count($voters) === 0): ?>
      <div class="empty">No voters found. Try adjusting your filters or search.</div>
    <?php else: ?>
    <div style="overflow:auto">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>ID Number</th>
            <th>Firstname</th>
            <th>Lastname</th>
            <th>Email</th>
            <th>Year Level</th>
            <th>Course</th>
            <th>Section</th>
            <th>Status</th>
            <th>Account</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($voters as $v): ?>
            <tr>
              <td><?= htmlspecialchars($v['voters_id']) ?></td>
              <td><?= htmlspecialchars($v['id_number']) ?></td>
              <td><?= htmlspecialchars($v['firstname']) ?></td>
              <td><?= htmlspecialchars($v['lastname']) ?></td>
              <td><?= htmlspecialchars($v['voters_email']) ?></td>
              <td><?= htmlspecialchars($v['year_level']) ?></td>
              <td><?= htmlspecialchars($v['course']) ?></td>
              <td><?= htmlspecialchars($v['section']) ?></td>
              <td>
                <?php
                  $st = strtolower($v['status']);
                  $cls = $st==='voted' ? 'b-ok' : ($st==='unvoted' ? 'b-warn' : 'b-neutral');
                ?>
                <span class="badge <?= $cls ?>"><?= htmlspecialchars($v['status']) ?></span>
              </td>
              <td>
                <?php
                  $ac = strtolower($v['account']);
                  $cls = $ac==='active' ? 'b-ok' : ($ac==='disabled' ? 'b-bad' : 'b-neutral');
                ?>
                <span class="badge <?= $cls ?>"><?= htmlspecialchars($v['account']) ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>
</main>

<script>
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

// Filters
const form=document.getElementById('filterForm');
let t;
form.addEventListener('input',()=>{clearTimeout(t);t=setTimeout(()=>form.submit(),300)});
form.addEventListener('change',()=>form.submit());
document.getElementById('clearBtn').addEventListener('click',()=>{
  ['search_name','filter_year','filter_course','filter_section'].forEach(id=>{
    const el=document.getElementById(id);
    if(!el)return;
    if(el.tagName==='SELECT')el.selectedIndex=0;else el.value='';
  });
  form.submit();
});
</script>
</body>
</html>

