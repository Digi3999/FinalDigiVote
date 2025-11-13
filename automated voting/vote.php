<?php
session_start();
require_once 'admin/dbcon.php';

if (!isset($_SESSION['voters_id'])) {
  header('Location: index.php');
  exit();
}
$session_id = $_SESSION['voters_id'];

/* ===== Helper: build approval clause if your table has one ===== */
function buildApprovedClause(PDO $pdo): string {
  try {
    $cands = ['approved','is_approved','approval','status','application_status'];
    $ph = implode(',', array_fill(0, count($cands), '?'));
    $stmt = $pdo->prepare("
      SELECT COLUMN_NAME
      FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME   = 'candidates'
        AND COLUMN_NAME  IN ($ph)
    ");
    $stmt->execute($cands);
    $existing = array_map(fn($r) => strtolower($r['COLUMN_NAME']), $stmt->fetchAll(PDO::FETCH_ASSOC));
    $existing = array_flip($existing);
    if (isset($existing['approved']))            return " AND approved = 1 ";
    if (isset($existing['is_approved']))         return " AND is_approved = 1 ";
    if (isset($existing['approval']))            return " AND approval = 1 ";
    if (isset($existing['status']))              return " AND LOWER(status)='approved' ";
    if (isset($existing['application_status']))  return " AND LOWER(application_status)='approved' ";
  } catch (Throwable $e) {}
  return "";
}

/* ===== Helper: resolve image path, handle spaces/%20, multi-dirs, placeholder ===== */
function resolveCandidateImage(?string $img): string {
  // Pretty inline SVG placeholder (always exists)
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

  // Try variants of the filename (DB might store encoded/decoded)
  $variants = [];
  $variants[] = ltrim($img, "/\\");
  $variants[] = urldecode($variants[0]);
  $variants[] = rawurldecode($variants[0]);

  // Typical upload folders used in your app
  $dirs = [
    '',                          // if DB already includes subpath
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
      // If DB provided path segments, keep them; else join folder + basename
      $candidateRel = $d ? ($d.'/'.basename($name)) : $name;
      $abs = str_replace('\\','/',$baseDir . '/' . $candidateRel);

      if (is_file($abs)) {
        // Convert absolute file path to a browser path
        $web = $abs;
        if ($docRoot && strpos($web, $docRoot) === 0) {
          $web = substr($web, strlen($docRoot));
        } else {
          $web = str_replace($baseDir, '', $web);
        }
        $web = str_replace('\\','/',$web);
        if ($web === '' || $web[0] !== '/') $web = '/'.$web;
        // Encode each segment (keeps slashes)
        $parts = array_map('rawurlencode', array_map('urldecode', explode('/', ltrim($web,'/'))));
        return '/'.implode('/', $parts);
      }
    }
  }
  return $placeholder;
}

/* ===== Election window ===== */
try {
  $schedule = $pdo->query("SELECT * FROM election_schedule ORDER BY id DESC LIMIT 1")
                  ->fetch(PDO::FETCH_ASSOC);
  $now = date('Y-m-d H:i:s');

  if (!$schedule) {
    $voting_open = false;
    $message = "No election schedule has been set yet.";
  } else {
    $start = $schedule['start_date'];
    $end   = $schedule['end_date'];
    if ($now < $start) {
      $voting_open = false;
      $message = "Voting has not started yet. Opens " . date("F j, Y g:i A", strtotime($start)) . ".";
    } elseif ($now > $end) {
      $voting_open = false;
      $message = "Voting period ended " . date("F j, Y g:i A", strtotime($end)) . ".";
    } else {
      $voting_open = true;
    }
  }
} catch (PDOException $e) {
  $voting_open = false;
  $message = "Error checking schedule: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>DigiVote • Cast Your Vote</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="css/bootstrap.min.css">

<style>
  :root{
    --bg: #f4f7fb;
    --surface: #ffffff;
    --text: #0f172a;
    --muted: #64748b;
    --brand: #2563eb;
    --brand-700:#1d4ed8;
    --ok:#16a34a; --warn:#d97706; --danger:#dc2626;
    --ring: rgba(37,99,235,.2);
    --shadow: 0 12px 28px rgba(2,6,23,.08);
    --radius: 16px;
    --chip: color-mix(in oklab, var(--brand) 12%, #e8eefc);
  }
  @media (prefers-color-scheme:dark){
    :root{
      --bg:#0b1020; --surface:#0f162d; --text:#e5e7eb; --muted:#94a3b8;
      --brand:#60a5fa; --brand-700:#3b82f6;
      --shadow:0 14px 30px rgba(0,0,0,.35); --chip:#14204a;
    }
  }
  *{box-sizing:border-box}
  body{background:var(--bg); color:var(--text); font-family:system-ui, -apple-system, Segoe UI, Roboto, Inter, Arial}
  a{color:inherit}

  .topbar{
    height:64px; display:flex; align-items:center; gap:14px;
    padding:0 18px; background:var(--surface);
    border-bottom:1px solid rgba(15,23,42,.08);
    position:sticky; top:0; z-index:10;
  }
  .topbar img{height:40px;border-radius:8px;box-shadow:var(--shadow)}
  .topbar h1{font-size:18px;margin:0;font-weight:800}

  .wrap{max-width:1100px;margin:18px auto;padding:0 16px}

  .status{
    border-radius:18px; padding:16px 18px; background:var(--surface);
    border:1px solid rgba(15,23,42,.08); box-shadow:var(--shadow);
    margin-bottom:18px;
  }
  .status .title{font-weight:800; margin:0 0 4px 0}
  .tone-open   .title{color:var(--ok)}
  .tone-soon   .title{color:var(--warn)}
  .tone-closed .title{color:var(--danger)}
  .status .meta{color:var(--muted); font-size:14px}

  .page-title{ font-size:28px; font-weight:800; margin:10px 0 6px; display:flex; align-items:center; gap:10px; }
  .page-title .chip{font-size:12px; padding:6px 10px; border-radius:999px; background:var(--chip); color:var(--brand);}

  .pos{
    margin-top:24px;
    background:var(--brand);
    color:#fff; font-weight:800; letter-spacing:.3px;
    text-align:center; padding:10px; border-radius:12px;
  }

  .grid{
    display:grid; gap:16px; grid-template-columns: repeat(12, 1fr);
    margin-top:14px;
  }
  @media (min-width: 640px){ .grid > *{ grid-column: span 6;} }
  @media (min-width: 992px){ .grid > *{ grid-column: span 4;} }

  .card-select{
    position:relative; border-radius:var(--radius); background:var(--surface);
    border:1px solid rgba(15,23,42,.08); overflow:hidden;
    box-shadow:var(--shadow);
  }
  .card-select .img{ height:190px; background:#cbd5e1; overflow:hidden; }
  .card-select .img img{ width:100%; height:100%; object-fit:cover; display:block; }
  .card-select .info{ padding:14px 14px 12px; }
  .name{font-weight:800; font-size:18px; margin:0}
  .party{color:var(--muted); font-size:14px; margin:2px 0 8px}
  .checkline{display:flex; align-items:center; gap:10px; justify-content:center; padding:10px 0 14px}
  .pretty{ --size:22px; width:var(--size); height:var(--size); border-radius:6px; border:2px solid #9ca3af; display:inline-grid; place-items:center; background:#fff; }
  input[type="checkbox"]{ position:absolute; inset:0; opacity:0; cursor:pointer; }

  .card-select:has(input:checked){
    outline: 3px solid var(--brand); border-color: transparent;
    box-shadow: 0 0 0 8px var(--ring), var(--shadow);
  }
  .card-select:has(input:checked) .pretty{ border-color: var(--brand); background:var(--brand); }
  .card-select:has(input:checked) .pretty::after{ content:"✓"; color:#fff; font-weight:900; font-size:14px; line-height:1; }
  .card-select:hover{ transform: translateY(-1px); transition:transform .08s ease; }

  .submitbar{
    position: sticky; bottom: 0; z-index: 9; margin-top: 24px;
    background: color-mix(in oklab, var(--surface) 85%, transparent);
    backdrop-filter: blur(6px) saturate(120%);
    border: 1px solid rgba(15,23,42,.08); border-radius: 14px;
    box-shadow: var(--shadow);
    display:flex; align-items:center; justify-content:space-between;
    padding: 12px 14px;
  }
  .submitbar .count{ color: var(--muted); }
  .submitbar .btn{ background: var(--brand); border:none; padding:10px 18px; border-radius:12px; color:#fff; font-weight:700; box-shadow: 0 10px 22px var(--ring); }
  .submitbar .btn:hover{ background: var(--brand-700); }
  .submitbar .btn:disabled{ opacity:.6; cursor:not-allowed; }

  .alert{ border-radius:16px; }
</style>
</head>
<body>

<div class="topbar">
  <img src="images/dowload.png" alt="STI">
  <h1>DigiVote</h1>
</div>

<div class="wrap">

  <?php
    $tone = 'tone-open'; $title = 'Voting is Open';
    if (!$schedule) { $tone=''; $title='No election schedule'; }
    elseif (!$voting_open) {
      $title = (strtotime($now) < strtotime($schedule['start_date'])) ? 'Voting Not Yet Open' : 'Voting Closed';
      $tone  = (strtotime($now) < strtotime($schedule['start_date'])) ? 'tone-soon' : 'tone-closed';
    }
  ?>
  <section class="status <?= $tone ?>">
    <h3 class="title"><?= htmlspecialchars($title) ?></h3>
    <?php if ($schedule): ?>
      <div class="meta">
        <strong>Start:</strong>
        <?= date('F j, Y • g:i A', strtotime($schedule['start_date'])) ?>
        &nbsp;&nbsp; | &nbsp;&nbsp;
        <strong>End:</strong>
        <?= date('F j, Y • g:i A', strtotime($schedule['end_date'])) ?>
      </div>
    <?php else: ?>
      <div class="meta">Admin hasn’t set a schedule yet.</div>
    <?php endif; ?>
  </section>

  <div class="page-title">
    Cast Your Vote
    <span class="chip">Choose one per position</span>
  </div>

  <?php if ($voting_open): ?>
    <form id="voteForm" action="submit_vote.php" method="POST">
      <?php
      try {
        $APPROVED = buildApprovedClause($pdo); // may be empty if you don't have such column
        $rows = $pdo->query("SELECT * FROM candidates WHERE 1=1 {$APPROVED} ORDER BY position ASC, lastname ASC")
                    ->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) {
          echo "<div class='alert alert-danger mt-3'>No candidates available.</div>";
        } else {
          $grouped = [];
          foreach ($rows as $r) { $grouped[$r['position']][] = $r; }

          foreach ($grouped as $position => $list):
      ?>
        <div class="pos"><?= strtoupper(htmlspecialchars($position)) ?></div>
        <div class="grid">
          <?php foreach ($list as $row):
              $imgPath = resolveCandidateImage($row['img'] ?? null);
              $name = htmlspecialchars(($row['firstname'] ?? '').' '.($row['lastname'] ?? ''));
              $party = htmlspecialchars($row['partylist'] ?? '');
              $id = (int)($row['candidate_id'] ?? 0);
          ?>
          <label class="card-select" data-position="<?= htmlspecialchars($position) ?>" title="Select <?= $name ?>">
            <input type="checkbox" class="pick" name="candidate_id[]" value="<?= $id ?>" data-position="<?= htmlspecialchars($position) ?>">
            <div class="img">
              <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= $name ?>" loading="lazy">
            </div>
            <div class="info text-center">
              <p class="name"><?= $name ?></p>
              <p class="party"><?= $party ?></p>
              <div class="checkline">
                <span class="pretty" aria-hidden="true"></span>
                <span class="text-muted">Tap to select</span>
              </div>
            </div>
          </label>
          <?php endforeach; ?>
        </div>
      <?php
          endforeach;
        }
      } catch (PDOException $e) {
        echo "<div class='alert alert-danger mt-3'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
      }
      ?>

      <div class="submitbar">
        <div class="count">
          Selected: <strong id="selectedCount">0</strong>
          <span class="text-muted"> (max 1 per position)</span>
        </div>
        <button id="submitBtn" class="btn" type="submit" disabled>Submit Vote</button>
      </div>
    </form>

  <?php else: ?>
    <div class="alert alert-warning text-center mt-4">
      <h4 class="mb-2">Voting Not Available</h4>
      <p class="mb-0"><?= htmlspecialchars($message) ?></p>
    </div>
  <?php endif; ?>
</div>

<script src="js/jquery.min.js"></script>
<script>
  // Enforce "one per position" while keeping the same candidate_id[] payload
  (function(){
    const picks   = Array.from(document.querySelectorAll('.pick'));
    const countEl = document.getElementById('selectedCount');
    const submit  = document.getElementById('submitBtn');

    function update(){
      const checked = picks.filter(i=>i.checked);
      countEl.textContent = checked.length;
      submit.disabled = checked.length === 0;
    }
    function uncheckOthersInPosition(pos, except){
      picks.forEach(i=>{
        if(i !== except && i.dataset.position === pos){ i.checked = false; }
      });
    }
    picks.forEach(input=>{
      input.addEventListener('change', e=>{
        if(e.target.checked){ uncheckOthersInPosition(e.target.dataset.position, e.target); }
        update();
      });
    });
    update();
  })();
</script>
</body>
</html>


