<?php
session_start();
require 'admin/dbcon.php';

// ✅ Check if user is logged in
if (!isset($_SESSION['voters_id']) || trim($_SESSION['voters_id']) === '') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['voters_id'];

/**
 * Check if a column exists on a table.
 * Returns true if SELECT of that column compiles, false otherwise.
 */
function column_exists(PDO $pdo, string $table, string $column): bool {
    try {
        // This will throw if column doesn't exist (no rows read)
        $pdo->query("SELECT `$column` FROM `$table` LIMIT 0");
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

$hasEmail = column_exists($pdo, 'voters', 'email');

// ✅ Fetch user info from voters table (include email only if it exists)
if ($hasEmail) {
    $stmt = $pdo->prepare("SELECT firstname, lastname, year_level, course, section, email FROM voters WHERE voters_id = :id LIMIT 1");
} else {
    $stmt = $pdo->prepare("SELECT firstname, lastname, year_level, course, section FROM voters WHERE voters_id = :id LIMIT 1");
}
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

$firstname = trim($user['firstname'] ?? '');
$lastname  = trim($user['lastname'] ?? '');
$email     = $hasEmail ? trim($user['email'] ?? '') : '';
$fullname  = trim(($firstname !== '' ? $firstname : '') . ' ' . ($lastname !== '' ? $lastname : ''));

/** Build initials from name (fallback: first two letters of voters_id) */
function dv_initials(string $first, string $last, string $fallbackSeed = 'U'): string {
    $f = mb_substr(trim($first), 0, 1);
    $l = mb_substr(trim($last), 0, 1);
    if ($f !== '' || $l !== '') return mb_strtoupper($f . $l);
    // fallback: use first 2 chars of fallback seed
    return mb_strtoupper(mb_substr($fallbackSeed, 0, 2));
}
$initials = dv_initials($firstname, $lastname, (string)$user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DigiVote • Voter Profile</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
  :root{
    --bg: #f6f7fb;
    --surface: #ffffff;
    --text: #0f172a;           /* slate-900 */
    --muted: #6b7280;          /* gray-500 */
    --brand: #2563eb;          /* blue-600 */
    --brand-700:#1d4ed8;
    --ring: rgba(37, 99, 235, .25);
    --ok:#16a34a;

    --shadow-sm: 0 6px 18px rgba(2,6,23,.05);
    --shadow:    0 20px 40px rgba(2,6,23,.08);

    --sidebar-w: 84px;
    --header-h: 68px;
    --radius-lg: 18px;
    --radius-md: 14px;
    --radius-sm: 10px;
  }

  @media (prefers-color-scheme: dark){
    :root{
      --bg: #0b1020;
      --surface: #0f162d;
      --text: #e5e7eb;
      --muted:#94a3b8;
      --brand:#60a5fa;
      --brand-700:#3b82f6;
      --ring: rgba(96,165,250,.25);
      --shadow-sm: 0 10px 25px rgba(0,0,0,.25);
      --shadow:    0 20px 50px rgba(0,0,0,.35);
    }
  }

  *{ box-sizing: border-box; }
  html, body { height: 100%; }
  body {
    margin: 0;
    font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial;
    background:
      radial-gradient(1000px 420px at 110% -10%, rgba(37,99,235,.10), transparent 60%),
      radial-gradient(900px 380px at -10% -20%, rgba(16,185,129,.10), transparent 60%),
      var(--bg);
    color: var(--text);
    display: grid;
    grid-template-columns: var(--sidebar-w) 1fr;
    grid-template-rows: var(--header-h) 1fr;
    grid-template-areas:
      "sidebar header"
      "sidebar main";
  }

  /* Sidebar */
  .sidebar {
    grid-area: sidebar;
    position: sticky; top: 0;
    height: 100dvh;
    border-right: 1px solid color-mix(in oklab, var(--text) 10%, transparent);
    background: color-mix(in oklab, var(--surface) 88%, transparent);
    display: flex; flex-direction: column; align-items: center;
    padding: 14px 10px;
    z-index: 30;
    backdrop-filter: saturate(130%) blur(6px);
  }
  .logo {
    width: 52px; height: 52px; border-radius: 12px;
    box-shadow: var(--shadow-sm);
    object-fit: cover;
  }
  .snav { margin-top: 18px; display:flex; flex-direction:column; gap:10px; width:100%; align-items:center; }
  .snav a {
    width: 52px; height: 42px; display:grid; place-items:center;
    text-decoration:none; color: var(--text);
    border-radius: 12px; border:1px solid transparent;
    transition: background .15s, transform .04s, border .15s;
  }
  .snav a:hover { background: color-mix(in oklab, var(--brand) 12%, transparent); }
  .snav a.active { border-color: color-mix(in oklab, var(--brand) 35%, transparent); }

  /* Header */
  .header {
    grid-area: header;
    position: sticky; top: 0;
    height: var(--header-h);
    display:flex; align-items:center; justify-content:space-between;
    padding: 0 18px;
    border-bottom: 1px solid color-mix(in oklab, var(--text) 10%, transparent);
    background: color-mix(in oklab, var(--surface) 86%, transparent);
    backdrop-filter: saturate(130%) blur(6px);
    z-index: 40;
  }
  .title {
    font-weight: 800; letter-spacing:.2px; font-size: 20px;
  }
  .crumbs { color: var(--muted); font-size: 13px; }

  .actions { display:flex; gap:10px; align-items:center; }
  .btn {
    display:inline-flex; align-items:center; gap:8px;
    padding: 8px 12px; border-radius: 12px; border: 1px solid transparent;
    background: var(--brand); color:#fff; font-weight:600; text-decoration:none;
    box-shadow: 0 10px 20px var(--ring);
  }
  .btn:hover { background: var(--brand-700); }
  .btn.secondary{
    background: transparent; color: var(--text);
    border-color: color-mix(in oklab, var(--text) 14%, transparent);
  }
  .btn.secondary:hover{
    background: color-mix(in oklab, var(--brand) 10%, transparent);
  }

  /* Main */
  .main {
    grid-area: main;
    padding: 22px clamp(16px, 3.5vw, 36px) 36px;
  }

  /* Profile Card (hero) */
  .card {
    background: var(--surface);
    border: 1px solid color-mix(in oklab, var(--text) 10%, transparent);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow);
    overflow: hidden;
  }
  .hero {
    padding: 28px clamp(18px, 3vw, 28px);
    background:
      linear-gradient(180deg, color-mix(in oklab, var(--brand) 16%, transparent), transparent 62%),
      var(--surface);
  }
  .hero-top {
    display:flex; align-items:center; gap:16px; flex-wrap:wrap;
    justify-content: space-between;
  }
  .hero-left {
    display:flex; align-items:center; gap:16px;
  }
  .avatar {
    width: 84px; height: 84px; border-radius: 20px;
    display:grid; place-items:center; font-size: 28px; font-weight: 800; color:#fff;
    background: linear-gradient(135deg, var(--brand), var(--brand-700));
    box-shadow: var(--shadow-sm);
    user-select:none;
  }
  .pmeta { display:flex; flex-direction:column; gap:4px; }
  .pname { font-size: clamp(18px, 2.2vw, 28px); font-weight: 800; letter-spacing:.2px; }
  .prole { color: var(--muted); font-weight:600; }

  .hero-actions { display:flex; gap:10px; }

  .divider { height: 1px; background: color-mix(in oklab, var(--text) 10%, transparent); margin: 16px 0 0; }

  .body {
    padding: 18px clamp(18px, 3vw, 28px) 24px;
    background: color-mix(in oklab, var(--surface) 96%, transparent);
  }

  .grid {
    display:grid;
    grid-template-columns: repeat(12, 1fr);
    gap:16px;
  }

  .info {
    grid-column: span 12;
    background: var(--surface);
    border: 1px solid color-mix(in oklab, var(--text) 10%, transparent);
    border-radius: var(--radius-md);
    padding: 16px 16px 6px;
    box-shadow: var(--shadow-sm);
  }

  .info h3 {
    margin: 0 0 10px 0; font-size: 14px; letter-spacing:.25px;
    color: var(--muted); text-transform: uppercase;
  }

  .pairs {
    display:grid; grid-template-columns: repeat(6, 1fr); gap: 10px 16px;
  }
  @media (max-width: 1100px){ .pairs{ grid-template-columns: repeat(3, 1fr); } }
  @media (max-width: 640px){ .pairs{ grid-template-columns: repeat(2, 1fr); } }

  .pair {
    background: color-mix(in oklab, var(--brand) 9%, transparent);
    border: 1px solid color-mix(in oklab, var(--brand) 25%, transparent);
    border-radius: 12px;
    padding: 12px 12px 10px;
  }
  .k { font-size:12px; color: var(--muted); margin-bottom: 2px; }
  .v { font-size:16px; font-weight:700; }

  .footnote {
    color: var(--muted);
    font-size: 12px;
    margin-top: 10px;
  }
</style>
</head>
<body>

  <!-- Sidebar -->
  <aside class="sidebar">
    <img class="logo" src="images/dowload.png" alt="STI Logo">
    <nav class="snav">
      <a href="dashboard.php" class="active" title="Dashboard">🏠</a>
      <a href="results.php" title="Results">📊</a>
      <a href="candidate_info.php" title="Candidates">👤</a>
      <a href="statistics.php" title="Statistics">📈</a>
      <a href="about.php" title="About">ℹ️</a>
      <a href="logout.php" title="Logout">➡️</a>
    </nav>
  </aside>

  <!-- Header -->
  <header class="header">
    <div>
      <div class="title">Voter Profile</div>
      <div class="crumbs">Home / Profile</div>
    </div>
    
      
    </div>
  </header>

  <!-- Main -->
  <main class="main">
    <section class="card">
      <div class="hero">
        <div class="hero-top">
          <div class="hero-left">
            <div class="avatar" aria-hidden="true"><?= htmlspecialchars($initials) ?></div>
            <div class="pmeta">
              <div class="pname"><?= htmlspecialchars($fullname !== '' ? $fullname : 'Voter') ?></div>
              <div class="prole">Voter • DigiVote</div>
            </div>
          </div>

          
        </div>

        <div class="divider"></div>
      </div>

      <div class="body">
        <div class="grid">
          <div class="info">
            <h3>Profile Details</h3>
            <div class="pairs">
              <div class="pair">
                <div class="k">Year Level</div>
                <div class="v"><?= htmlspecialchars($user['year_level'] ?? '—') ?></div>
              </div>
              <div class="pair">
                <div class="k">Course / Strand</div>
                <div class="v"><?= htmlspecialchars($user['course'] ?? '—') ?></div>
              </div>
              <div class="pair">
                <div class="k">Section</div>
                <div class="v"><?= htmlspecialchars($user['section'] ?? '—') ?></div>
              </div>
              <div class="pair">
                <div class="k">Student Name</div>
                <div class="v"><?= htmlspecialchars($fullname !== '' ? $fullname : '—') ?></div>
              </div>
              <?php if ($hasEmail): ?>
              <div class="pair">
                <div class="k">Email</div>
                <div class="v"><?= htmlspecialchars($email !== '' ? $email : '—') ?></div>
              </div>
              <?php endif; ?>
              <div class="pair">
                <div class="k">Status</div>
                <div class="v"><span style="color:var(--ok);">Active</span></div>
              </div>
            </div>

            <div class="footnote">If any detail is incorrect, click <b>Edit Profile</b> to update your information or contact your election administrator.</div>
          </div>
        </div>
      </div>
    </section>
  </main>

</body>
</html>

