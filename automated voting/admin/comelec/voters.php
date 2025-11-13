<?php
/* admin/voters.php — Voters page using the SAME dashboard header + collapsible sidebar layout */
session_start();
require '../dbcon.php';

/* ----------------- Add voter logic ----------------- */
if (isset($_POST['add_voter'])) {
    $id_number    = trim($_POST['id_number'] ?? '');
    $password     = trim($_POST['password'] ?? '');
    $firstname    = trim($_POST['firstname'] ?? '');
    $lastname     = trim($_POST['lastname'] ?? '');
    $voters_email = trim($_POST['voters_email'] ?? '');
    $year_level   = trim($_POST['year_level'] ?? '');
    $status       = trim($_POST['status'] ?? '');
    $account      = trim($_POST['account'] ?? 'Active');
    $course       = trim($_POST['course'] ?? '');
    $section      = trim($_POST['section'] ?? '');

    try {
        $stmt = $pdo->prepare("
            INSERT INTO voters 
                (id_number, password, firstname, lastname, voters_email, year_level, status, account, course, section)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$id_number, $password, $firstname, $lastname, $voters_email, $year_level, $status, $account, $course, $section]);

        $_SESSION['flash_ok'] = 'Voter added successfully!';
        header('Location: voters.php');
        exit;
    } catch (Throwable $e) {
        $_SESSION['flash_err'] = 'Failed to add voter. Please try again.';
        header('Location: voters.php');
        exit;
    }
}

/* ----------------- Filters & counts ----------------- */
$filter  = $_GET['filter'] ?? 'all';

$count  = $pdo->query("SELECT COUNT(*) AS total FROM voters")->fetch(PDO::FETCH_ASSOC);
$count1 = $pdo->query("SELECT COUNT(*) AS total FROM voters WHERE status = 'Voted'")->fetch(PDO::FETCH_ASSOC);
$count2 = $pdo->query("SELECT COUNT(*) AS total FROM voters WHERE status = 'Unvoted'")->fetch(PDO::FETCH_ASSOC);

if ($filter === 'voted') {
    $query = $pdo->query("SELECT * FROM voters WHERE status = 'Voted' ORDER BY voters_id DESC");
} elseif ($filter === 'unvoted') {
    $query = $pdo->query("SELECT * FROM voters WHERE status = 'Unvoted' ORDER BY voters_id DESC");
} else {
    $query = $pdo->query("SELECT * FROM voters ORDER BY voters_id DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>DigiVote • Voters</title>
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
  .container{ max-width:1200px; margin:0 auto; }

  /* Page header */
  .pagehead{
    display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; margin-bottom:14px;
  }
  .pagehead h1{margin:0; font-size:24px; font-weight:900}
  .chipset{display:flex; gap:8px; flex-wrap:wrap}
  .chip{
    padding:8px 12px; border-radius:999px; border:1px solid color-mix(in oklab, var(--text) 12%, transparent);
    color:var(--text); background:var(--surface); text-decoration:none; font-weight:800; font-size:13px;
  }
  .chip.active{ background: color-mix(in oklab, var(--brand) 16%, transparent); color:var(--brand-700); outline:2px solid var(--ring); }
  .add-btn{
    padding:10px 14px; border-radius:12px; background:var(--brand); color:#fff; font-weight:900; border:none; cursor:pointer;
    box-shadow:0 10px 22px var(--ring);
  }
  .add-btn:active{ transform:translateY(1px) }

  /* Card / table */
  .card{
    background:var(--surface); border:var(--divider); border-radius:16px; box-shadow:var(--shadow);
  }
  .card .card-body{ padding:16px; }
  .table-wrap{ overflow:auto }
  table{
    border-collapse:collapse; width:100%; background:transparent;
    border:1px solid rgba(148,163,184,.25); border-radius:12px; overflow:hidden;
  }
  th,td{padding:12px 14px; border-bottom:1px solid rgba(148,163,184,.25); text-align:center}
  th{background:color-mix(in oklab, var(--brand) 8%, transparent); color:var(--text); font-weight:800; font-size:12px; letter-spacing:.12em; text-transform:uppercase}
  tr:last-child td{border-bottom:0}

  .badge{display:inline-block; padding:6px 10px; border-radius:999px; font-weight:800; font-size:12px}
  .badge.ok{background: color-mix(in oklab, var(--ok) 18%, transparent); color:#065f46}
  .badge.no{background: color-mix(in oklab, var(--danger) 18%, transparent); color:#7f1d1d}

  /* Alerts */
  .alert{padding:10px 12px; border-radius:12px; font-weight:700; margin-bottom:12px}
  .ok{background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0}
  .err{background:#fef2f2; color:#7f1d1d; border:1px solid #fecaca}

  /* Modal */
  .modal-backdrop{
    position:fixed; inset:0; background:rgba(2,6,23,.45); display:none; place-items:center; z-index:100;
  }
  .modal-backdrop.show{ display:grid; }
  .modal{
    width:min(720px, 92vw); background:var(--surface); border-radius:16px; box-shadow:0 25px 60px rgba(2,6,23,.3); border:var(--divider);
    overflow:hidden;
  }
  .modal-header{
    padding:14px 16px; display:flex; align-items:center; justify-content:space-between;
    background: color-mix(in oklab, var(--brand) 10%, transparent); border-bottom:var(--divider);
  }
  .modal-header h3{margin:0; font-size:18px; font-weight:900}
  .modal-body{ padding:16px; display:grid; grid-template-columns:1fr 1fr; gap:12px }
  .modal-footer{ padding:14px 16px; display:flex; justify-content:flex-end; gap:8px; border-top:var(--divider) }
  .field{display:flex; flex-direction:column; gap:6px}
  .field label{font-size:12px; font-weight:800}
  .field input, .field select{
    padding:10px 12px; border-radius:12px; border:1px solid rgba(148,163,184,.45); background:#fff; color:#111827;
  }
  .btn{ padding:10px 14px; border-radius:12px; border:none; font-weight:900; cursor:pointer }
  .btn-secondary{ background:#e5e7eb; color:#111827 }
  .btn-primary{ background:var(--brand); color:#fff; box-shadow:0 8px 18px var(--ring) }
  .btn-primary:active, .btn-secondary:active{ transform:translateY(1px) }

  @media (max-width: 760px){
    .modal-body{ grid-template-columns:1fr; }
  }
</style>
</head>
<body>

<header class="topbar">
  <div class="brand">
    <button class="toggle" id="toggle">☰</button>
    <img src="../../images/dowload.png" alt="STI">
    <div class="title">DigiVote</div>
  </div>
  
  </div>
</header>

<aside id="sidebar" class="sidebar">
  <nav class="nav">
    <a href="dashboard.php"><span class="ico">🏠</span><span class="lbl">Home</span></a>
    <a href="applicant.php"><span class="ico">👥</span><span class="lbl">Applicants</span></a>
    <a href="voters.php" class="active"><span class="ico">➕</span><span class="lbl">Add Voters</span></a>
    <a href="../logout.php"><span class="ico">↪️</span><span class="lbl">Logout</span></a>
  </nav>
</aside>

<main id="main" class="main">
  <div class="container">
    <?php if (!empty($_SESSION['flash_ok'])): ?>
      <div class="alert ok"><?= $_SESSION['flash_ok']; unset($_SESSION['flash_ok']); ?></div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_err'])): ?>
      <div class="alert err"><?= $_SESSION['flash_err']; unset($_SESSION['flash_err']); ?></div>
    <?php endif; ?>

    <div class="pagehead">
      <h1>Voters List</h1>
      <div class="chipset">
        <a class="chip <?= $filter==='all' ? 'active':'' ?>" href="voters.php?filter=all">All (<?= (int)$count['total'] ?>)</a>
        <a class="chip <?= $filter==='voted' ? 'active':'' ?>" href="voters.php?filter=voted">Voted (<?= (int)$count1['total'] ?>)</a>
        <a class="chip <?= $filter==='unvoted' ? 'active':'' ?>" href="voters.php?filter=unvoted">Unvoted (<?= (int)$count2['total'] ?>)</a>
        <button class="add-btn" id="openModal">+ Add Voter</button>
      </div>
    </div>

    <section class="card">
      <div class="card-body">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID Number</th>
                <th>Password</th>
                <th>Name</th>
                <th>Email</th>
                <th>Year Level</th>
                <th>Course</th>
                <th>Section</th>
                <th>Status</th>
                <th>Account</th>
              </tr>
            </thead>
            <tbody>
              <?php while($row = $query->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                  <td><?= htmlspecialchars($row['id_number']) ?></td>
                  <td><?= htmlspecialchars($row['password']) ?></td>
                  <td><?= htmlspecialchars($row['firstname'].' '.$row['lastname']) ?></td>
                  <td><?= htmlspecialchars($row['voters_email']) ?></td>
                  <td><?= htmlspecialchars($row['year_level']) ?></td>
                  <td><?= htmlspecialchars($row['course']) ?></td>
                  <td><?= htmlspecialchars($row['section']) ?></td>
                  <td>
                    <?php if (strcasecmp($row['status'], 'Voted') === 0): ?>
                      <span class="badge ok">Voted</span>
                    <?php else: ?>
                      <span class="badge no">Unvoted</span>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($row['account']) ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </div>
</main>

<!-- Add Voter Modal -->
<div class="modal-backdrop" id="modal">
  <form class="modal" method="POST">
    <div class="modal-header">
      <h3>Add New Voter</h3>
      <button type="button" class="avatar-btn" id="closeModal" title="Close">✕</button>
    </div>
    <div class="modal-body">
      <div class="field">
        <label>ID Number</label>
        <input type="text" name="id_number" required>
      </div>
      <div class="field">
        <label>Password</label>
        <input type="text" name="password" required>
      </div>
      <div class="field">
        <label>First Name</label>
        <input type="text" name="firstname" required>
      </div>
      <div class="field">
        <label>Last Name</label>
        <input type="text" name="lastname" required>
      </div>
      <div class="field">
        <label>Email</label>
        <input type="email" name="voters_email" required>
      </div>
      <div class="field">
        <label>Year Level</label>
        <select name="year_level" required>
          <option value="">Select</option>
          <option>1st Year</option>
          <option>2nd Year</option>
          <option>3rd Year</option>
          <option>4th Year</option>
          <option>Grade 11</option>
          <option>Grade 12</option>
        </select>
      </div>
      <div class="field">
        <label>Course</label>
        <input type="text" name="course" required>
      </div>
      <div class="field">
        <label>Section</label>
        <input type="text" name="section" required>
      </div>
      <div class="field">
        <label>Status</label>
        <select name="status" required>
          <option>Unvoted</option>
          <option>Voted</option>
        </select>
      </div>
      <div class="field">
        <label>Account</label>
        <select name="account" required>
          <option>Active</option>
          <option>Inactive</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="closeModal2">Cancel</button>
      <button type="submit" name="add_voter" class="btn btn-primary">Add Voter</button>
    </div>
  </form>
</div>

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

  // Profile button → navigate (guard if missing)
  const profileBtn = document.getElementById('profileBtn');
  if (profileBtn) {
    profileBtn.addEventListener('click', () => {
      window.location.href = 'profile.php';
    });
  }

  // Modal controls (guarded to avoid JS errors)
  const modal      = document.getElementById('modal');
  const openModal  = document.getElementById('openModal');
  const closeModal = document.getElementById('closeModal');
  const closeModal2= document.getElementById('closeModal2');

  function showModal(){ modal.classList.add('show'); }
  function hideModal(){ modal.classList.remove('show'); }

  if (openModal)  openModal.addEventListener('click', showModal);
  if (closeModal) closeModal.addEventListener('click', hideModal);
  if (closeModal2) closeModal2.addEventListener('click', hideModal);
  modal?.addEventListener('click', (e) => {
    if (e.target === modal) hideModal();
  });
</script>
</body>
</html>

