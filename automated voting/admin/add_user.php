<?php
/* admin/add_user.php */
require 'dbcon.php';
session_start();

/* ---------------- Server-side validation ---------------- */
$success = '';
$error   = '';
$old     = [
  'fullname'   => '',
  'email'      => '',
  'role'       => '',
  'position'   => '',
  'department' => '',
  'bio'        => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
    }
    $password = trim((string)($_POST['password'] ?? ''));

    if ($old['fullname'] === '' || $old['email'] === '' || $password === '' ||
        $old['role'] === '' || $old['position'] === '' || $old['department'] === '' || $old['bio'] === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            $chk = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
            $chk->execute([$old['email']]);
            if ($chk->fetchColumn()) {
                $error = 'Email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (fullname, email, password, role, position, department, bio)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $old['fullname'],
                    $old['email'],
                    $hash,
                    $old['role'],
                    $old['position'],
                    $old['department'],
                    $old['bio']
                ]);
                $success = '✅ User added successfully as ' . htmlspecialchars($old['role']) . '!';
                foreach ($old as $k => $_) $old[$k] = '';
            }
        } catch (PDOException $e) {
            $error = ($e->getCode() === '23000')
                ? 'Email already exists.'
                : 'Database error. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>DigiVote • Add User</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />

<!-- Inter font (same as dashboard) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

<style>
  :root{
    /* === same vars as dashboard === */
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

  /* ===== Form card styles (tidy) ===== */
  .card{
    max-width:640px; margin:0 auto; background:#fff; border:1px solid var(--line);
    border-radius:16px; box-shadow:var(--shadow); padding:22px 22px 18px;
  }
  .card h1{margin:0 0 12px; font-size:26px}
  .sub{margin:0 0 18px; color:var(--muted); font-size:14px}

  .alert{padding:10px 12px; border-radius:12px; margin-bottom:12px; font-weight:600}
  .ok{background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0}
  .err{background:#fef2f2; color:#7f1d1d; border:1px solid #fecaca}

  .grid{display:grid; gap:12px}
  label{font-size:13px; font-weight:700}
  input, select, textarea{
    width:100%; padding:12px 12px; border:1px solid var(--line); border-radius:12px; outline:none; background:#fff; font-size:14px;
  }
  input:focus, select:focus, textarea:focus{
    border-color:#93c5fd; box-shadow:0 0 0 3px rgba(147,197,253,.35);
  }
  .row{display:grid; grid-template-columns:1fr; gap:12px}
  .pwd-row{display:grid; grid-template-columns:1fr auto; gap:8px; align-items:end}
  .toggle{
    padding:10px 12px; border:1px solid var(--line); background:#f8fafc; border-radius:12px; cursor:pointer; font-weight:700;
  }
  .btn{
    margin-top:6px; width:100%; padding:12px 16px; border:none; border-radius:12px; background:var(--brand-600); color:#fff; font-weight:800; cursor:pointer;
    box-shadow:0 10px 20px var(--ring);
  }
  .btn:active{transform:translateY(1px)}
  .hint{font-size:12px; color:var(--muted)}
  @media (max-width: 900px){ .main{margin-left:0} }
</style>
</head>
<body>

<!-- ===== Header (same as dashboard) ===== -->
<header class="app-header">
  <div class="brand">
    <img src="../images/dowload.png" alt="STI Logo">
    <div class="brand-title">DigiVote</div>
  </div>
  
  </div>
</header>

<!-- ===== Sidebar (same as dashboard) ===== -->
<aside id="sidebar" class="sidebar">
  <nav class="nav">
    <a href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
    <a href="applicants.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
    <a href="voting.php"><span class="icon">🗳</span><span class="label">Voting</span></a>
    <a href="results.php"><span class="icon">📊</span><span class="label">Results</span></a>
    <a href="set_date.php"><span class="icon">🗓</span><span class="label">Set Time & Date</span></a>
    <a href="admin_statistics.php"><span class="icon">📈</span><span class="label">Statistics</span></a>
    <a href="admin_helpdesk.php"><span class="icon">❓</span><span class="label">Helpdesk</span></a>
    <a href="about.php"><span class="icon">ℹ️</span><span class="label">About</span></a>
    <a class="active" href="add_user.php"><span class="icon">➕</span><span class="label">Add User</span></a>
    <a href="archive_results.php"><span class="icon">📁</span><span class="label">Archive Results</span></a>
    <a href="logout.php"><span class="icon">➡️</span><span class="label">Logout</span></a>
  </nav>
</aside>

<!-- ===== Floating Toggle (same as dashboard) ===== -->
<button id="sidebarToggle" class="floating-toggle" aria-label="Toggle sidebar">☰</button>

<!-- ===== Main ===== -->
<main id="main" class="main">
  <section class="card">
    <h1>Add User</h1>
    <?php if ($success): ?>
      <div class="alert ok"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="grid">
        <div class="row">
          <div>
            <label for="fullname">Full Name</label>
            <input id="fullname" name="fullname" value="<?= htmlspecialchars($old['fullname']) ?>" placeholder="Juan Dela Cruz" required autofocus />
          </div>
        </div>

        <div class="row">
          <div>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="<?= htmlspecialchars($old['email']) ?>" placeholder="name@example.com" required />
            <div class="hint">Make sure this email is unique.</div>
          </div>
        </div>

        <div class="pwd-row">
          <div>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="Minimum 6 characters" minlength="6" required />
          </div>
          <button type="button" class="toggle" id="togglePwd" aria-label="Show or hide password">Show</button>
        </div>

        <div class="row">
          <div>
            <label for="role">Role</label>
            <select id="role" name="role" required>
              <option value="">-- Select Role --</option>
              <option value="Admin"   <?= $old['role']==='Admin'?'selected':'' ?>>Admin</option>
              <option value="Teacher" <?= $old['role']==='Teacher'?'selected':'' ?>>Teacher</option>
            </select>
          </div>
        </div>

        <div class="row">
          <div>
            <label for="position">Position</label>
            <input id="position" name="position" value="<?= htmlspecialchars($old['position']) ?>" placeholder="e.g., System Administrator" required />
          </div>
        </div>

        <div class="row">
          <div>
            <label for="department">Department</label>
            <input id="department" name="department" value="<?= htmlspecialchars($old['department']) ?>" placeholder="e.g., IT Department" required />
          </div>
        </div>

        <div class="row">
          <div>
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio" rows="4" placeholder="Short biography…" required><?= htmlspecialchars($old['bio']) ?></textarea>
          </div>
        </div>

        <button class="btn" type="submit">Add User</button>
      </div>
    </form>
  </section>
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

  // Show/Hide password
  const t = document.getElementById('togglePwd');
  const p = document.getElementById('password');
  t?.addEventListener('click', ()=>{
    const is = p.type === 'password';
    p.type = is ? 'text' : 'password';
    t.textContent = is ? 'Hide' : 'Show';
  });
</script>
</body>
</html>


