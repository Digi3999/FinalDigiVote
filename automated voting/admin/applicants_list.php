<?php
/* admin/applicants_list.php */
require_once 'dbcon.php';

use Twilio\Rest\Client;
require_once __DIR__ . '/../vendor/autoload.php'; // autoload for Twilio etc.

/* ---------- Utility: column exists ---------- */
function column_exists(PDO $pdo, string $table, string $column): bool {
    try { $pdo->query("SELECT `$column` FROM `$table` LIMIT 0"); return true; }
    catch (Throwable $e) { return false; }
}

/* ---------- Folders for images (under admin/) ---------- */
$APPLICANTS_DIR = __DIR__ . '/uploads/applicants/';
$CANDIDATES_DIR = __DIR__ . '/uploads/candidates/';
@is_dir($APPLICANTS_DIR) || @mkdir($APPLICANTS_DIR, 0777, true);
@is_dir($CANDIDATES_DIR) || @mkdir($CANDIDATES_DIR, 0777, true);

/* ---------- Twilio (optional) ---------- */
function send_sms($to, $message) {
  // Load credentials from environment variables (safer than hard-coding)
  $sid    = getenv('TWILIO_ACCOUNT_SID') ?: getenv('TWILIO_SID');
  $token  = getenv('TWILIO_AUTH_TOKEN') ?: getenv('TWILIO_TOKEN');
  $from   = getenv('TWILIO_PHONE_NUMBER') ?: getenv('TWILIO_FROM');

  if (empty($sid) || empty($token) || empty($from)) {
    // Missing credentials — do not attempt to send SMS
    error_log("Twilio credentials not configured; skipping SMS to {$to}");
    return;
  }

  try {
    $client = new Client($sid, $token);
    // normalize PH numbers
    if (preg_match('/^09\d{9}$/', $to)) { $to = '+63' . substr($to, 1); }
    $client->messages->create($to, ['from' => $from, 'body' => $message]);
  } catch (Exception $e) {
    // silently ignore in UI; log if needed
    error_log('Twilio send error: ' . $e->getMessage());
  }
}

/* ---------- Position order map for consistent display ---------- */
$POSITION_ORDER = [
    'President'       => 1,
    'Vice President'  => 2,           // your list had "Vice President" (single) for applicants
    'Secretary'       => 3,
    'Treasurer'       => 4,
    'Auditor'         => 5,
    'P.I.O'           => 6,
    // If you later add more, assign ranks accordingly
];

/* Check if candidates table has position_order column */
$HAS_POS_ORDER = column_exists($pdo, 'candidates', 'position_order');

/* ---------- Approve / Deny ---------- */
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    try {
        $stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = ?");
        $stmt->execute([$id]);
        $applicant = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$applicant) {
            echo "<script>alert('Applicant not found.'); window.location='applicants_list.php';</script>";
            exit;
        }

        $phone  = $applicant['phone'] ?? '';
        $posStr = trim($applicant['position'] ?? '');  // can be comma-separated (but you used single selection in UI)
        // If multiple positions were submitted, take the first (primary) for candidates list
        $primaryPosition = $posStr !== '' ? trim(explode(',', $posStr)[0]) : '';

        // normalize position names to the expected keys (basic cleanup)
        $normalized = str_ireplace(['vice president internal','vice president external'], 'Vice President', $primaryPosition);
        $normalized = preg_replace('/\s+/', ' ', $normalized);
        $positionForCandidate = $normalized ?: 'Candidate';

        if ($action === 'approve') {
            // set status
            $pdo->prepare("UPDATE applicants SET status = 'approved' WHERE id = ?")->execute([$id]);

            // image: save filename only; copy from applicants → candidates
            $img_filename = basename((string)($applicant['img'] ?? ''));
            if ($img_filename !== '' && is_file($APPLICANTS_DIR . $img_filename)) {
                @copy($APPLICANTS_DIR . $img_filename, $CANDIDATES_DIR . $img_filename);
            }

            // Insert into candidates (avoid duplicates)
            $exists = $pdo->prepare("SELECT COUNT(*) FROM candidates WHERE firstname = ? AND lastname = ? AND position = ?");
            $exists->execute([$applicant['firstname'], $applicant['lastname'], $positionForCandidate]);

            if ((int)$exists->fetchColumn() === 0) {
                if ($HAS_POS_ORDER) {
                    $ins = $pdo->prepare("
                        INSERT INTO candidates (position, position_order, firstname, lastname, year_level, gender, img)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $ins->execute([
                        $positionForCandidate,
                        $POSITION_ORDER[$positionForCandidate] ?? 999,
                        $applicant['firstname'],
                        $applicant['lastname'],
                        $applicant['year_level'] ?? '',
                        $applicant['gender'] ?? '',
                        $img_filename
                    ]);
                } else {
                    // fallback if column doesn't exist
                    $ins = $pdo->prepare("
                        INSERT INTO candidates (position, firstname, lastname, year_level, gender, img)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $ins->execute([
                        $positionForCandidate,
                        $applicant['firstname'],
                        $applicant['lastname'],
                        $applicant['year_level'] ?? '',
                        $applicant['gender'] ?? '',
                        $img_filename
                    ]);
                }
            }

            if (!empty($phone)) {
                send_sms($phone, "Hi {$applicant['firstname']}, your application has been APPROVED!");
            }

            echo "<script>alert('✅ Applicant approved successfully!'); window.location='applicants_list.php';</script>";
            exit;

        } elseif ($action === 'deny') {
            $pdo->prepare("UPDATE applicants SET status = 'denied' WHERE id = ?")->execute([$id]);

            if (!empty($phone)) {
                send_sms($phone, "Hi {$applicant['firstname']}, your application has been DENIED.");
            }

            echo "<script>alert('❌ Applicant denied successfully!'); window.location='applicants_list.php';</script>";
            exit;
        }

    } catch (PDOException $e) {
        echo "<script>alert('Database error: " . addslashes($e->getMessage()) . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>DigiVote • Applicants List</title>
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
    --sidebar-w:260px; --sidebar-w-collapsed:78px; --header-h:64px;
    --line: color-mix(in oklab, var(--text) 12%, transparent);
  }
  *{box-sizing:border-box}
  html,body{height:100%}
  body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,Segoe UI,Roboto,Arial}

  .app-header{position:fixed; inset:0 0 auto 0; height:var(--header-h); backdrop-filter:saturate(120%) blur(6px);
    background:color-mix(in oklab, var(--surface) 88%, transparent); border-bottom:1px solid var(--line);
    display:flex; align-items:center; justify-content:space-between; padding:0 20px; z-index:50;}
  .brand{display:flex; gap:12px; align-items:center}
  .brand img{height:42px; border-radius:8px; box-shadow:var(--shadow)}
  .brand-title{font-size:20px; font-weight:800}

  .sidebar{position:fixed; top:var(--header-h); left:0; bottom:0; width:var(--sidebar-w); transition:width .25s ease;
    padding:18px 12px; background:var(--surface); border-right:1px solid var(--line); z-index:40;}
  .sidebar.collapsed{ width:var(--sidebar-w-collapsed) }
  .nav{ margin-top:46px; display:flex; flex-direction:column; gap:6px }
  .nav a{text-decoration:none; color:var(--text); display:flex; align-items:center; gap:12px; padding:10px 12px; border-radius:12px; font-weight:600;}
  .nav a:hover{ background: color-mix(in oklab, var(--brand) 12%, transparent) }
  .nav a.active{ background:#eef2ff; color:#2746e6 }
  .nav .icon{ width:28px; text-align:center }
  .sidebar.collapsed .label{ display:none }
  .sidebar.collapsed .nav a{ justify-content:center }

  .floating-toggle{position:fixed; left: calc(var(--sidebar-w) - 12px); top: calc(var(--header-h) + 12px);
    width:36px; height:36px; display:grid; place-items:center; border-radius:999px; background:var(--brand-600); color:#fff; border:none; cursor:pointer;
    box-shadow:0 6px 18px rgba(37, 99, 235, .35); z-index:45; transition:left .25s ease;}

  .main{margin-top:calc(var(--header-h) + 14px); margin-left:var(--sidebar-w); padding: 0 min(4vw, 32px) 28px; transition:margin-left .25s ease; min-height:calc(100dvh - var(--header-h));}
  .main.expanded{ margin-left:var(--sidebar-w-collapsed) }

  .panel{background:var(--surface); border:1px solid var(--line); border-radius:14px; box-shadow:var(--shadow); padding:18px 20px;}
  h1{margin:0 0 14px 0;font-weight:900}
  .table-wrap{ overflow:auto; }
  table{border-collapse:collapse; width:100%; background:#fff; border:1px solid var(--line); border-radius:12px; overflow:hidden; box-shadow:var(--shadow);}
  th,td{padding:12px 14px; border-bottom:1px solid var(--line); text-align:left}
  th{background:#f9fafb; color:#111827; font-weight:800; font-size:13px; letter-spacing:.2px; text-transform:uppercase}
  tr:last-child td{border-bottom:0}

  .btn{ padding:8px 12px; border-radius:10px; font-weight:800; text-decoration:none; display:inline-block }
  .btn-approve{ background:#10b981; color:#fff; box-shadow:0 8px 18px rgba(16,185,129,.25) }
  .btn-deny{ background:#ef4444; color:#fff; box-shadow:0 8px 18px rgba(239,68,68,.25) }
  .btn:active{ transform:translateY(1px) }
  .noaction{ color:var(--muted); font-style:italic }
</style>
</head>
<body>

<header class="app-header">
  <div class="brand">
    <img src="../images/dowload.png" alt="STI Logo">
    <div class="brand-title">DigiVote</div>
  </div>
</header>

<aside id="sidebar" class="sidebar">
  <nav class="nav">
    <a href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
    <a class="active" href="applicants_list.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
    <a href="voting.php"><span class="icon">🗳</span><span class="label">Voting</span></a>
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

<button id="sidebarToggle" class="floating-toggle" title="Toggle menu" aria-label="Toggle sidebar">☰</button>

<main id="main" class="main">
  <h1>Applicants List</h1>

  <section class="panel">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Strand/Course</th>
            <th>Year Level</th>
            <th>Section</th>
            <th>Gender</th>
            <th>Position</th>
            <th>Status</th>
            <th style="width:220px">Action</th>
          </tr>
        </thead>
        <tbody>
        <?php
          try {
              $stmt = $pdo->query("SELECT * FROM applicants ORDER BY id DESC");
              if ($stmt->rowCount() > 0) {
                  while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                      $id = (int)$row['id'];
                      $name = htmlspecialchars(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? ''));
                      $strand = htmlspecialchars($row['strand_course'] ?? '');
                      $year = htmlspecialchars($row['year_level'] ?? '');
                      $section = htmlspecialchars($row['section'] ?? '');
                      $gender = htmlspecialchars($row['gender'] ?? '');
                      $position = htmlspecialchars($row['position'] ?? '');
                      $status = htmlspecialchars($row['status'] ?? '');

                      echo "<tr>
                        <td>{$name}</td>
                        <td>{$strand}</td>
                        <td>{$year}</td>
                        <td>{$section}</td>
                        <td>{$gender}</td>
                        <td>{$position}</td>
                        <td>{$status}</td>
                        <td>";

                      if (strtolower($row['status'] ?? '') === 'pending') {
                          echo "<a href='applicants_list.php?action=approve&id={$id}' class='btn btn-approve'>Approve</a> ";
                          echo "<a href='applicants_list.php?action=deny&id={$id}' class='btn btn-deny'>Deny</a>";
                      } else {
                          echo "<span class='noaction'>No Action Available</span>";
                      }

                      echo "</td></tr>";
                  }
              } else {
                  echo "<tr><td colspan='8' style='text-align:center; color:var(--muted)'>No applicants found</td></tr>";
              }
          } catch (PDOException $e) {
              echo "<tr><td colspan='8' style='color:#ef4444; text-align:center;'>Error: " . htmlspecialchars($e->getMessage()) . "</td></tr>";
          }
        ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<script>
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

