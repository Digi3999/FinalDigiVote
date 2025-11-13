<?php
require_once '../dbcon.php'; // PDO

$success = false;
$error = '';

if (isset($_POST['submit'])) {
    $firstname  = $_POST['firstname']  ?? '';
    $middlename = $_POST['middlename'] ?? '';
    $lastname   = $_POST['lastname']   ?? '';
    $year_level = implode(", ", $_POST['year_level'] ?? []);
    $position   = implode(", ", $_POST['position'] ?? []);
    $school     = $_POST['school'] ?? '';
    $academic_year = $_POST['academic_year'] ?? '';
    $achievement = $_POST['achievement'] ?? '';
    $platform_title = $_POST['platform_title'] ?? '';
    $platform_description = $_POST['platform_description'] ?? '';
    $phone = $_POST['phone'] ?? '';

    // Image upload
    $img = '';
    if (!empty($_FILES['profile_image']['name']) && $_FILES['profile_image']['error'] === 0) {
        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) { mkdir($uploadDir, 0777, true); }
        $fileName = time() . '_' . basename($_FILES['profile_image']['name']);
        $img = 'uploads/' . $fileName;
        if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadDir . $fileName)) {
            $error = 'Failed to upload image. Please check folder permission.';
            $img = '';
        }
    }

    $status = 'Pending';

    if (trim($firstname) === '' || trim($lastname) === '') {
        $error = 'First name and Last name are required!';
    } else {
        $stmt = $pdo->prepare("INSERT INTO applicants 
            (firstname, middlename, lastname, year_level, position, school, academic_year, achievement, platform_title, platform_description, img, phone, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$firstname, $middlename, $lastname, $year_level, $position, $school, $academic_year, $achievement, $platform_title, $platform_description, $img, $phone, $status]);
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>DigiVote • Applicant Form</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
  :root{
    --bg:#f5f7fb; --surface:#ffffff; --text:#0f172a; --muted:#64748b;
    --brand:#2563eb; --brand-700:#1d4ed8; --ring:rgba(37,99,235,.22);
    --ok:#16a34a; --warn:#d97706; --danger:#dc2626;
    --radius:16px; --shadow:0 14px 30px rgba(2,6,23,.07);
    --divider:1px solid rgba(15,23,42,.08);
    --header:64px; --sidebar:240px; --sidebar-collapsed:80px;
  }
  @media (prefers-color-scheme:dark){
    :root{
      --bg:#0b1020; --surface:#0f162d; --text:#e5e7eb; --muted:#94a3b8;
      --brand:#60a5fa; --brand-700:#3b82f6; --ring:rgba(96,165,250,.22);
      --shadow:0 16px 34px rgba(0,0,0,.35); --divider:1px solid rgba(148,163,184,.18);
    }
  }
  *{box-sizing:border-box}
  body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial}

  /* Topbar */
  .topbar{
    position:fixed; inset:0 0 auto 0; height:var(--header);
    background:var(--surface); border-bottom:var(--divider);
    display:flex; align-items:center; justify-content:space-between;
    padding:0 16px; z-index:50;
  }
  .brand{display:flex; align-items:center; gap:12px;}
  .brand img{height:40px;border-radius:8px;box-shadow:var(--shadow)}
  .brand .title{font-size:20px;font-weight:800}
  .actions{display:flex;align-items:center;gap:14px}
  .toggle{
    width:38px;height:38px;border-radius:12px;border:none;cursor:pointer;
    background:var(--brand);color:#fff;font-size:18px;box-shadow:0 10px 22px var(--ring);
  }
  .avatar-btn{
    width:36px;height:36px;border-radius:50%;border:none;cursor:pointer;
    background:#e2e8f0;color:#334155;display:grid;place-items:center;font-weight:800;
  }
  .avatar-btn:focus{ outline:3px solid var(--ring); }

  /* Sidebar */
  .sidebar{
    position:fixed; top:var(--header); left:0; bottom:0; width:var(--sidebar);
    background:var(--surface); border-right:var(--divider);
    transition:width .25s ease; z-index:40; padding:14px 10px;
  }
  .sidebar.collapsed{ width:var(--sidebar-collapsed); }
  .logo-lg{display:block;margin:6px auto 14px;width:82px}
  .nav{display:flex;flex-direction:column;gap:6px;margin-top:6px}
  .nav a{
    text-decoration:none;color:var(--text);font-weight:600;
    display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:12px;
  }
  .nav a:hover{background:color-mix(in oklab,var(--brand) 12%, transparent)}
  .nav a.active{background:color-mix(in oklab,var(--brand) 18%, transparent);outline:2px solid var(--ring)}
  .nav .ico{width:26px;text-align:center}
  .nav .lbl{white-space:nowrap}
  .sidebar.collapsed .lbl{display:none}
  .sidebar.collapsed .nav a{justify-content:center}

  /* Main area */
  .main{margin-top:var(--header); margin-left:var(--sidebar); transition:margin-left .25s ease; padding:22px}
  .main.expanded{ margin-left:var(--sidebar-collapsed) }
  .wrap{max-width:980px;margin:0 auto}

  /* Form card */
  .card{
    background:var(--surface); border:var(--divider); border-radius:18px;
    box-shadow:var(--shadow);
  }
  .card-head{
    padding:18px 22px; border-bottom:var(--divider);
  }
  .title{font-size:22px;font-weight:800;margin:0}
  .subtitle{color:var(--muted);font-size:14px;margin-top:4px}

  .card-body{ padding:18px 22px 8px }

  /* 2-col responsive grid */
  .grid{display:grid;grid-template-columns:repeat(12,1fr);gap:14px}
  .col-12{grid-column:span 12}
  .col-6{grid-column:span 12}
  @media (min-width:900px){ .col-6{grid-column:span 6} }

  /* Floating labels */
  .field{position:relative}
  .input{
    width:100%; padding:14px 12px 12px; border-radius:12px; border:1px solid rgba(15,23,42,.15);
    background:transparent; color:inherit; font:inherit; outline:none;
    transition:border .15s, box-shadow .15s, background .15s;
  }
  .input:focus{ border-color:var(--brand); box-shadow:0 0 0 6px var(--ring) }
  .label{
    position:absolute; left:12px; top:12px; pointer-events:none;
    padding:0 6px; background:var(--surface); color:var(--muted);
    transition:transform .12s ease, color .12s ease, top .12s ease;
  }
  .input:focus + .label,
  .input:not(:placeholder-shown) + .label{
    color:var(--brand); top:-8px; transform:scale(.9);
  }

  /* Chips (checkboxes) */
  .chips{display:flex;flex-wrap:wrap;gap:8px}
  .chip{
    display:inline-flex;align-items:center;gap:8px; padding:9px 12px;
    border:1px solid rgba(15,23,42,.18); border-radius:999px; cursor:pointer; user-select:none;
    transition:background .12s, border .12s, color .12s;
    background:transparent;
  }
  .chip input{appearance:none; width:16px;height:16px;border:2px solid #94a3b8;border-radius:4px;display:inline-block}
  .chip input:checked{ background:var(--brand); border-color:var(--brand) }
  .chip input:checked::after{ content:"✓"; display:block; color:#fff; font-size:12px; text-align:center; line-height:12px; transform:translateY(-2px) }
  .chip:hover{ background:color-mix(in oklab,var(--brand) 10%, transparent) }

  /* Textarea */
  textarea.input{ min-height:110px; resize:vertical }

  /* Upload */
  .upload{
    display:flex; align-items:center; gap:12px; flex-wrap:wrap;
  }
  .preview{
    width:72px; height:72px; border-radius:12px; border:1px dashed rgba(15,23,42,.18);
    display:grid; place-items:center; overflow:hidden; background:#e2e8f0;
  }
  .preview img{ width:100%; height:100%; object-fit:cover }

  /* Sticky submit */
  .form-actions{
    position:sticky; bottom:10px; margin-top:10px;
    background:color-mix(in oklab,var(--surface) 85%, transparent);
    backdrop-filter:blur(6px) saturate(120%);
    border:var(--divider); border-radius:14px; box-shadow:var(--shadow);
    display:flex; justify-content:flex-end; gap:8px; padding:10px 12px;
  }
  .btn{
    background:var(--brand); border:none; color:#fff; font-weight:700;
    padding:10px 16px; border-radius:12px; cursor:pointer;
    box-shadow:0 10px 22px var(--ring);
  }
  .btn:hover{ background:var(--brand-700) }

  .error{ color:var(--danger); text-align:center; margin:8px 0 }
</style>
</head>
<body>

<!-- Header -->
<div class="topbar">
  <div class="brand">
    <button class="toggle" id="toggle">☰</button>
    <img src="../../images/dowload.png" alt="STI">
    <div class="title">DigiVote</div>
  </div>
  
  </div>
</div>

<!-- Sidebar -->
<div id="sidebar" class="sidebar">
  
  <nav class="nav">
    <a href="dashboard.php"><span class="ico">🏠</span><span class="lbl">Home</span></a>
    <a href="applicant.php" class="active"><span class="ico">👥</span><span class="lbl">Applicants</span></a>
    <a href="voters.php"><span class="ico">➕</span><span class="lbl">Add Voters</span></a>
    <a href="../logout.php"><span class="ico">↪️</span><span class="lbl">Logout</span></a>
  </nav>
</div>

<!-- Main -->
<main id="main" class="main">
  <div class="wrap">
    <?php if (!empty($error)): ?>
      <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form class="card" method="POST" enctype="multipart/form-data">
      <div class="card-head">
        <h2 class="title">Applicant Form</h2>
        <div class="subtitle">Fill in the details below. Fields with * are required.</div>
      </div>

      <div class="card-body">
        <div class="grid">
          <div class="col-6">
            <div class="field">
              <input class="input" type="text" name="firstname" placeholder=" " required>
              <label class="label">First Name *</label>
            </div>
          </div>
          <div class="col-6">
            <div class="field">
              <input class="input" type="text" name="middlename" placeholder=" ">
              <label class="label">Middle Name</label>
            </div>
          </div>
          <div class="col-12">
            <div class="field">
              <input class="input" type="text" name="lastname" placeholder=" " required>
              <label class="label">Last Name *</label>
            </div>
          </div>

          <div class="col-12">
            <div class="field">
              <div class="label" style="position:static; transform:none; top:auto; background:transparent; color:var(--text); margin-bottom:8px; font-weight:700">Year Level</div>
              <div class="chips">
                <?php foreach (['G11','G12','1st Year','2nd Year','3rd Year','4th Year'] as $opt): ?>
                  <label class="chip"><input type="checkbox" name="year_level[]" value="<?= htmlspecialchars($opt) ?>"> <?= htmlspecialchars($opt) ?></label>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <div class="col-12">
            <div class="field">
              <div class="label" style="position:static; transform:none; top:auto; background:transparent; color:var(--text); margin-bottom:8px; font-weight:700">Position</div>
              <div class="chips">
                <?php foreach (['President','Vice President','Secretary','Treasurer','Auditor','P.I.O'] as $pos): ?>
                  <label class="chip"><input type="checkbox" name="position[]" value="<?= htmlspecialchars($pos) ?>"> <?= htmlspecialchars($pos) ?></label>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <div class="col-6">
            <div class="field">
              <input class="input" type="text" name="school" placeholder=" ">
              <label class="label">School</label>
            </div>
          </div>
          <div class="col-6">
            <div class="field">
              <input class="input" type="text" name="phone" placeholder=" ">
              <label class="label">Phone</label>
            </div>
          </div>

          <div class="col-6">
            <div class="field">
              <input class="input" type="text" name="academic_year" placeholder=" ">
              <label class="label">Academic Year</label>
            </div>
          </div>
          <div class="col-6">
            <div class="field">
              <input class="input" type="text" name="achievement" placeholder=" ">
              <label class="label">Achievement</label>
            </div>
          </div>

          <div class="col-6">
            <div class="field">
              <input class="input" type="text" name="platform_title" placeholder=" ">
              <label class="label">Platform Title</label>
            </div>
          </div>
          <div class="col-12">
            <div class="field">
              <textarea class="input" name="platform_description" placeholder=" "></textarea>
              <label class="label">Platform Description</label>
            </div>
          </div>

          <div class="col-12">
            <div class="field">
              <div class="label" style="position:static; transform:none; top:auto; background:transparent; color:var(--text); margin-bottom:8px; font-weight:700">Profile Image</div>
              <div class="upload">
                <div class="preview" id="preview"><span style="font-size:12px;color:#475569">No image</span></div>
                <input class="input" type="file" name="profile_image" id="profile_image" accept="image/*" style="flex:1">
                <span id="fileName" class="subtitle"></span>
              </div>
            </div>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn" name="submit">Submit</button>
        </div>
      </div>
    </form>
  </div>
</main>

<script>
  // Sidebar toggle with persistence
  const sidebar = document.getElementById('sidebar');
  const main    = document.getElementById('main');
  const toggle  = document.getElementById('toggle');
  function applyState(collapsed){
    sidebar.classList.toggle('collapsed', collapsed);
    if(main) main.classList.toggle('expanded', collapsed);
  }
  toggle?.addEventListener('click', () => {
    const collapsed = !sidebar.classList.contains('collapsed');
    applyState(collapsed);
    try{ localStorage.setItem('dv.admin.sidebar', collapsed ? '1' : '0'); }catch(e){}
  });
  (function restore(){
    try{ applyState(localStorage.getItem('dv.admin.sidebar')==='1'); }catch(e){}
  })();

  // Profile button click (no dropdown)
  document.getElementById('profileBtn')?.addEventListener('click', () => {
    window.location.href = 'profile.php';
  });

  // Image preview
  const fileInput = document.getElementById('profile_image');
  const preview   = document.getElementById('preview');
  const fileName  = document.getElementById('fileName');
  fileInput?.addEventListener('change', (e) => {
    const f = e.target.files?.[0];
    if (!f) { preview.innerHTML = '<span style="font-size:12px;color:#475569">No image</span>'; fileName.textContent=''; return; }
    fileName.textContent = f.name;
    const reader = new FileReader();
    reader.onload = (ev) => {
      preview.innerHTML = '<img alt="preview">';
      preview.querySelector('img').src = ev.target.result;
    };
    reader.readAsDataURL(f);
  });
</script>

<?php if ($success): ?>
<script>
Swal.fire({
  title: "Success!",
  text: "Applicant added successfully!",
  icon: "success",
  confirmButtonColor: "#2563eb"
});
</script>
<?php endif; ?>
</body>
</html>
