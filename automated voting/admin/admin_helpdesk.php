<?php
session_start();
require_once 'dbcon.php';

/* ---------- Auth simulation ---------- */
$admin_id = 1;
if (!$admin_id) {
  header("Location: index.php");
  exit();
}

/* ---------- Build conversations ---------- */
$sql = "
WITH rel AS (
  SELECT
    m.*,
    CASE
      WHEN m.sender_type='voter' THEN m.sender_id
      WHEN m.sender_type='admin' THEN m.receiver_id
      ELSE NULL
    END AS voter_id_normalized
  FROM messages m
  WHERE (m.sender_type='voter' AND m.receiver_id = :admin)
     OR (m.sender_type='admin' AND m.sender_id   = :admin)
),
last_msg AS (
  SELECT voter_id_normalized AS voters_id, MAX(created_at) AS last_time
  FROM rel GROUP BY voter_id_normalized
),
last_msg_text AS (
  SELECT r.voter_id_normalized AS voters_id, r.message, r.created_at,
         ROW_NUMBER() OVER (PARTITION BY r.voter_id_normalized ORDER BY r.created_at DESC) AS rn
  FROM rel r
),
unread AS (
  SELECT voter_id_normalized AS voters_id, COUNT(*) AS unread_count
  FROM rel
  WHERE sender_type='voter' AND is_read=0
  GROUP BY voter_id_normalized
)
SELECT
  v.voters_id, v.firstname, v.lastname,
  COALESCE(lm.last_time,'1970-01-01 00:00:00') AS last_time,
  COALESCE(lmt.message,'') AS last_message,
  COALESCE(u.unread_count,0) AS unread_count
FROM voters v
JOIN last_msg lm            ON lm.voters_id = v.voters_id
LEFT JOIN last_msg_text lmt ON lmt.voters_id = v.voters_id AND lmt.rn = 1
LEFT JOIN unread u          ON u.voters_id = v.voters_id
ORDER BY lm.last_time DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':admin' => $admin_id]);
$threads = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>DigiVote • Admin Helpdesk</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

<style>
:root{
  --bg:#f6f7fb; --surface:#ffffff; --text:#0f172a; --muted:#6b7280;
  --brand:#2563eb; --brand-600:#2563eb; --brand-700:#1d4ed8;
  --ring:rgba(37,99,235,.25); --shadow:0 10px 25px rgba(2,6,23,.06);
  --sidebar-w:260px; --sidebar-w-collapsed:78px; --header-h:64px;
  --line: color-mix(in oklab, var(--text) 12%, transparent);
  --radius:16px;
}
*{box-sizing:border-box}
html,body{height:100%}
body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,Segoe UI,Roboto,Arial}

/* ===== Header ===== */
.app-header{
  position:fixed; inset:0 0 auto 0; height:var(--header-h);
  backdrop-filter:saturate(120%) blur(6px);
  background:color-mix(in oklab, var(--surface) 88%, transparent);
  border-bottom:1px solid var(--line);
  display:flex; align-items:center; justify-content:space-between;
  padding:0 20px; z-index:50;
}
.brand{display:flex; gap:12px; align-items:center}
.brand img{height:42px; border-radius:8px; box-shadow:var(--shadow)}
.brand-title{font-size:20px; font-weight:800}
.header-actions{display:flex; gap:16px; align-items:center}
.profile-icon{
  font-size:22px; text-decoration:none; color:var(--text);
  transition:color .2s ease;
}
.profile-icon:hover{ color:var(--brand-600); }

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

/* ===== Floating Toggle (bound to sidebar using sibling selector) ===== */
.floating-toggle{
  position:fixed;
  top: calc(var(--header-h) + 12px);
  left: var(--sidebar-w);
  transform: translateX(-50%);
  width:38px; height:38px; display:grid; place-items:center;
  border-radius:999px; background:var(--brand-600); color:#fff; border:none; cursor:pointer;
  box-shadow:0 6px 18px rgba(37,99,235,.35);
  z-index:120; transition:left .25s ease;
}
.sidebar.collapsed ~ .floating-toggle{ left: var(--sidebar-w-collapsed); }

/* ===== Main ===== */
.main{
  margin-top:calc(var(--header-h) + 14px);
  margin-left:var(--sidebar-w);
  transition:margin-left .25s ease;
  min-height:calc(100dvh - var(--header-h));
}
.sidebar.collapsed ~ .main{ margin-left:var(--sidebar-w-collapsed); }

/* ===== Chat Layout ===== */
.app{
  display:grid;
  grid-template-columns:320px 1fr;
  height:calc(100vh - var(--header-h) - 14px);
  background:var(--bg);
}
.threads{background:var(--surface); border-right:1px solid var(--line); display:flex; flex-direction:column;}
.t-head{padding:14px 16px; border-bottom:1px solid var(--line); font-weight:800}
.t-search{padding:10px 12px; border-bottom:1px solid var(--line)}
.t-search input{width:100%; padding:10px 12px; border:1px solid var(--line); border-radius:10px; outline:none}
.t-list{overflow-y:auto; padding:8px 0;}
.t-item{display:flex; gap:10px; align-items:center; padding:10px 12px; cursor:pointer;}
.t-item:hover{background:#f3f4f6}
.t-item.active{background:#eef2ff}
.t-avatar{width:38px; height:38px; border-radius:50%; display:grid; place-items:center; background:#dbeafe; color:#1e3a8a; font-weight:800;}
.t-meta{flex:1; min-width:0}
.t-name{font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis}
.t-preview{font-size:12px; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis}
.t-unread{margin-left:auto; min-width:20px; padding:0 6px; height:20px; border-radius:999px; background:var(--brand-600); color:#fff; display:grid; place-items:center; font-size:12px; font-weight:800}

/* Chat panel */
.chat{display:grid; grid-template-rows:auto 1fr auto; background:var(--surface);}
.chat-header{display:flex; align-items:center; gap:10px; padding:14px 18px; border-bottom:1px solid var(--line);}
.status-dot{width:10px;height:10px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,.18)}
.chat-header h3{margin:0;font-size:16px;font-weight:800}
.chat-scroll{overflow-y:auto;padding:18px;background:radial-gradient(at 120% -20%,rgba(37,99,235,.06),transparent 40%),radial-gradient(at -20% 120%,rgba(99,102,241,.05),transparent 40%)}
.row{display:flex;gap:10px;margin:6px 0}
.row.me{justify-content:flex-end}
.bubble{max-width:70%;padding:10px 12px;border-radius:var(--radius);background:#eef2ff;color:var(--text)}
.row.me .bubble{background:var(--brand-600);color:#fff}
.bubble .meta{font-size:11px;color:var(--muted);margin-top:6px}
.row.me .bubble .meta{color:#dbeafe}
.composer-wrap{border-top:1px solid var(--line);padding:10px}
.composer{display:flex;align-items:center;gap:10px}
.textbox{flex:1;display:flex;align-items:center;gap:10px;background:#f3f6fb;border:1px solid var(--line);border-radius:12px;padding:10px 12px}
.textbox input{flex:1;border:none;outline:none;background:transparent;font-size:14px}
.btn{background:var(--brand-600);color:#fff;padding:10px 14px;border:none;border-radius:12px;font-weight:700;cursor:pointer}
.empty{display:grid;place-items:center;padding:24px;color:var(--muted)}
.day-sep{text-align:center;margin:10px 0;color:var(--muted);font-size:12px;font-weight:600;}
</style>
</head>
<body>

<!-- Header -->
<header class="app-header">
  <div class="brand">
    <img src="../images/dowload.png" alt="STI Logo">
    <div class="brand-title">DigiVote</div>
  </div>
  
</header>

<!-- Sidebar -->
<aside id="sidebar" class="sidebar">
  <nav class="nav">
    <a href="dashboard.php"><span class="icon">🏠</span><span class="label">Home</span></a>
    <a href="applicants.php"><span class="icon">👤</span><span class="label">Applicants</span></a>
    <a href="voting.php"><span class="icon">🗳</span><span class="label">Voting</span></a>
    <a href="results.php"><span class="icon">📊</span><span class="label">Results</span></a>
    <a href="set_date.php"><span class="icon">🗓</span><span class="label">Set Time & Date</span></a>
    <a href="admin_statistics.php"><span class="icon">📈</span><span class="label">Statistics</span></a>
    <a class="active" href="admin_helpdesk.php"><span class="icon">❓</span><span class="label">Helpdesk</span></a>
    <a href="about.php"><span class="icon">ℹ️</span><span class="label">About</span></a>
    <a href="add_user.php"><span class="icon">➕</span><span class="label">Add User</span></a>
    <a href="archive_results.php"><span class="icon">📁</span><span class="label">Archive Results</span></a>
    <a href="logout.php"><span class="icon">➡️</span><span class="label">Logout</span></a>
  </nav>
</aside>

<!-- Floating toggle (placed AFTER sidebar so sibling selector works) -->
<button id="sidebarToggle" class="floating-toggle" aria-label="Toggle sidebar">☰</button>

<!-- Main -->
<main id="main" class="main">
  <div class="app">
    <aside class="threads">
      <div class="t-head">Conversations</div>
      <div class="t-search"><input type="text" id="filter" placeholder="Search voter…"></div>
      <div class="t-list" id="thread-list">
        <?php if (!$threads): ?>
          <div class="empty">No conversations yet.</div>
        <?php else: foreach ($threads as $t):
          $name = trim(($t['firstname'] ?? '').' '.($t['lastname'] ?? ''));
          $initials = strtoupper(mb_substr($t['firstname']??'',0,1).mb_substr($t['lastname']??'',0,1));
          $unread = (int)($t['unread_count'] ?? 0);
          $last  = htmlspecialchars($t['last_message'] ?? '');
        ?>
          <div class="t-item" data-voter="<?= (int)$t['voters_id'] ?>" data-name="<?= htmlspecialchars($name) ?>">
            <div class="t-avatar"><?= htmlspecialchars($initials ?: 'V') ?></div>
            <div class="t-meta">
              <div class="t-name"><?= htmlspecialchars($name ?: 'Unknown voter') ?></div>
              <div class="t-preview"><?= $last ?></div>
            </div>
            <?php if ($unread>0): ?><div class="t-unread"><?= $unread ?></div><?php endif; ?>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </aside>

    <section class="chat">
      <div class="chat-header">
        <div class="status-dot"></div>
        <div>
          <h3 id="chatTitle">Helpdesk Chat</h3>
          <div id="chatSubtitle" style="font-size:12px;color:var(--muted)">Select a conversation to start</div>
        </div>
      </div>
      <div class="chat-scroll" id="chat"></div>
      <div class="composer-wrap">
        <div class="composer">
          <div class="textbox">
            <input id="input" type="text" placeholder="Type your message…" autocomplete="off" />
          </div>
          <button id="sendBtn" class="btn">Send</button>
        </div>
      </div>
    </section>
  </div>
</main>

<script>
/* ===== Sidebar Toggle (dashboard behavior) ===== */
const sidebar = document.getElementById('sidebar');
const toggler = document.getElementById('sidebarToggle');
const main = document.getElementById('main');

function applyCollapsed(collapsed){
  sidebar.classList.toggle('collapsed', collapsed);
  // main & toggle position are controlled by CSS sibling selectors
  localStorage.setItem('admin.sidebar.collapsed', collapsed ? '1' : '0');
}
(function restore(){
  const saved = localStorage.getItem('admin.sidebar.collapsed') === '1';
  applyCollapsed(saved);
})();
toggler.addEventListener('click', () => {
  applyCollapsed(!sidebar.classList.contains('collapsed'));
});

/* ===== Chat Logic ===== */
const ADMIN_ID = <?= (int)$admin_id ?>;
const SENDER_TYPE = 'admin';
const API_GET  = 'fetch_messages.php';
const API_SEND = 'insert_message.php';
let currentVoterId = null, polling = null;

const listEl  = document.getElementById('thread-list');
const chatEl  = document.getElementById('chat');
const inputEl = document.getElementById('input');
const sendBtn = document.getElementById('sendBtn');
const titleEl = document.getElementById('chatTitle');
const subEl   = document.getElementById('chatSubtitle');
const filterEl= document.getElementById('filter');

function el(tag, cls, html){ const e=document.createElement(tag); if(cls)e.className=cls; if(html!=null)e.innerHTML=html; return e; }
function fmtTime(ts){ const d=new Date(ts); return d.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}); }
function fmtDay(ts){ const d=new Date(ts); return d.toLocaleDateString([], {month:'short', day:'numeric', year:'numeric'}); }

function render(messages){
  chatEl.innerHTML = '';
  if (!messages || !messages.length){
    chatEl.appendChild(el('div','empty','No messages yet.'));
    return;
  }
  let lastDay = null;
  messages.forEach(m=>{
    const ts = m.created_at || new Date().toISOString();
    const day = fmtDay(ts);
    if(day !== lastDay){ chatEl.appendChild(el('div','day-sep', day)); lastDay = day; }
    const isMe = m.sender_type === SENDER_TYPE;
    const row = el('div', 'row ' + (isMe ? 'me' : ''));
    const text = (m.message || '').replace(/[&<>]/g, s => ({"&":"&amp;","<":"&lt;",">":"&gt;"}[s]));
    const bubble = el('div','bubble', text + '<div class="meta">' + fmtTime(ts) + (isMe ? ' ✓✓' : '') + '</div>');
    row.appendChild(bubble);
    chatEl.appendChild(row);
  });
  chatEl.scrollTop = chatEl.scrollHeight;
}

async function fetchMessages(){
  if (!currentVoterId) return;
  try{
    const res = await fetch(`${API_GET}?sender_id=${ADMIN_ID}&receiver_id=${currentVoterId}`, {headers:{'Accept':'application/json'}});
    if (res.ok){
      const data = await res.json();
      render(data);
    }
  }catch(e){ console.error(e); }
}
function startPolling(){
  if (polling) clearInterval(polling);
  fetchMessages();
  polling = setInterval(fetchMessages, 2500);
}
async function sendMessage(){
  const text = inputEl.value.trim();
  if (!text || !currentVoterId) return;
  try{
    await fetch(API_SEND, {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ sender_id:ADMIN_ID, receiver_id:currentVoterId, sender_type:SENDER_TYPE, message:text })
    });
    inputEl.value = '';
    await fetchMessages();
  }catch(e){ console.error(e); }
}

listEl?.addEventListener('click', e=>{
  const item = e.target.closest('.t-item'); if(!item) return;
  currentVoterId = Number(item.dataset.voter);
  document.querySelectorAll('.t-item').forEach(n=>n.classList.remove('active'));
  item.classList.add('active');
  titleEl.textContent = 'Chat with ' + (item.dataset.name || 'Voter');
  subEl.textContent = 'You are replying as Admin';
  const badge = item.querySelector('.t-unread'); if (badge) badge.remove();
  fetchMessages(); startPolling();
});

filterEl?.addEventListener('input', e=>{
  const q = (e.target.value || '').toLowerCase();
  document.querySelectorAll('.t-item').forEach(it=>{
    const name = (it.dataset.name || '').toLowerCase();
    it.style.display = name.includes(q) ? '' : 'none';
  });
});

sendBtn.addEventListener('click', sendMessage);
inputEl.addEventListener('keydown', e=>{ if(e.key==='Enter'){ e.preventDefault(); sendMessage(); } });
window.addEventListener('beforeunload', ()=> polling && clearInterval(polling));
</script>
</body>
</html>


