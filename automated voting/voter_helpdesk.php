<?php
session_start();
require 'admin/dbcon.php';

// ✅ Require login
if (!isset($_SESSION['voters_id'])) {
  header("Location: index.php");
  exit();
}

$voter_id = (int)$_SESSION['voters_id'];
$admin_id = 1;

// (Optional) names/avatars
$voter_name   = "You";
$voter_avatar = "https://ui-avatars.com/api/?background=0D8ABC&color=fff&name=You";
$admin_name   = "Helpdesk";
$admin_avatar = "https://ui-avatars.com/api/?background=111827&color=fff&name=H";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>DigiVote • Helpdesk</title>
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
      --line: color-mix(in oklab, var(--text) 12%, transparent);
      --bubble:#eef2ff; --bubble-me:#2563eb; --bubble-me-text:#fff;
    }
    @media (prefers-color-scheme: dark){
      :root{
        --bg:#0b1020; --surface:#0f162d; --text:#e5e7eb; --muted:#94a3b8;
        --brand:#60a5fa; --brand-600:#60a5fa; --brand-700:#3b82f6;
        --ring:rgba(96,165,250,.25);
        --shadow:0 10px 25px rgba(0,0,0,.35);
        --bubble:#101826; --bubble-me:#60a5fa; --bubble-me-text:#0b1020;
      }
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
    .header-actions{display:flex; gap:10px; align-items:center}
    .chip{padding:6px 10px; border-radius:999px; font-size:12px; color:var(--muted);
      border:1px dashed color-mix(in oklab, var(--text) 18%, transparent)}

    /* ===== Sidebar (same as dashboard) ===== */
    .sidebar{
      position:fixed; top:var(--header-h); left:0; bottom:0; width:var(--sidebar-w);
      transition:width .25s ease; padding:18px 12px; background:var(--surface);
      border-right:1px solid var(--line); z-index:40;
    }
    .sidebar.collapsed{ width:var(--sidebar-w-collapsed) }
    .floating-toggle{
      position:absolute; right:-14px; top:14px; width:36px; height:36px; display:grid; place-items:center;
      border-radius:999px; background:var(--brand-600); color:#fff; border:none; cursor:pointer;
      box-shadow:0 6px 18px rgba(37, 99, 235, .35);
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

    /* ===== Main (never hidden by header) ===== */
    .main{
      margin-top:calc(var(--header-h) + 14px);
      margin-left:var(--sidebar-w);
      padding: 0 min(4vw, 32px) 28px;
      transition:margin-left .25s ease;
      min-height:calc(100dvh - var(--header-h));
    }
    .main.expanded{ margin-left:var(--sidebar-w-collapsed) }

    /* ===== Chat UI ===== */
    .chat-card{
      max-width: 900px; margin: 0 auto;
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 20px;
      box-shadow: var(--shadow);
      overflow: hidden;
    }
    .chat-header{
      display:flex; align-items:center; gap:12px;
      padding:16px 18px;
      border-bottom:1px solid var(--line);
      background:var(--surface);
      position:sticky; top:0; z-index:5;
    }
    .chat-header .status-dot{
      width:10px; height:10px; border-radius:50%;
      background:#22c55e; box-shadow:0 0 0 3px rgba(34,197,94,.18);
    }
    .chat-area{ display:flex; height:min(70vh, 640px) }
    .chat-scroll{
      flex:1; overflow-y:auto; padding:18px 18px 4px;
      background:
        radial-gradient( at 120% -20%, rgba(37,99,235,.08), transparent 40% ) no-repeat,
        radial-gradient( at -20% 120%, rgba(99,102,241,.07), transparent 40% ) no-repeat;
    }

    .day-sep{ text-align:center; margin:18px 0; color:var(--muted); font-size:12px; font-weight:700; position:relative}
    .day-sep:before,.day-sep:after{content:""; position:absolute; top:50%; width:40%; height:1px; background:var(--line)}
    .day-sep:before{left:0} .day-sep:after{right:0}

    .row{display:flex; gap:10px; margin:2px 0}
    .row.me{ justify-content:flex-end }
    .avatar{ width:32px; height:32px; border-radius:50%; flex:0 0 auto; box-shadow:0 2px 10px rgba(0,0,0,.08) }
    .bubble{
      max-width:70%; padding:10px 12px; border-radius:16px; background:var(--bubble); color:var(--text);
      line-height:1.35; box-shadow:0 1px 0 rgba(17,24,39,.05)
    }
    .row.me .bubble{ background:var(--bubble-me); color:var(--bubble-me-text) }
    .bubble .meta{ display:flex; gap:8px; font-size:11px; color:var(--muted); margin-top:6px }
    .ticks{ font-size:12px; opacity:.8 }

    .composer-wrap{ border-top:1px solid var(--line); padding:10px; background:var(--surface); position:sticky; bottom:0; z-index:6 }
    .composer{ display:flex; gap:10px; align-items:center }
    .textbox{ flex:1; display:flex; align-items:center; gap:10px; background:var(--bg);
      border:1px solid var(--line); border-radius:12px; padding:10px 12px }
    .textbox input{ flex:1; border:none; outline:none; background:transparent; color:var(--text); font-size:14px }
    .btn{ border:none; border-radius:12px; background:var(--brand-600); color:#fff; font-weight:800; padding:10px 14px;
      box-shadow:0 10px 20px var(--ring); cursor:pointer }
    .btn:active{ transform:translateY(1px) }
    .btn:disabled{ filter:grayscale(1) brightness(.85); cursor:not-allowed }

    .typing{ display:flex; align-items:center; gap:8px; margin:8px 6px 2px; color:var(--muted); font-size:12px}
    .typing .dots{ display:inline-flex; gap:4px }
    .typing .dots i{ width:6px; height:6px; border-radius:50%; background:var(--muted); opacity:.6; animation:blink 1s infinite }
    .typing .dots i:nth-child(2){ animation-delay:.15s } .typing .dots i:nth-child(3){ animation-delay:.3s }
    @keyframes blink{0%,80%,100%{opacity:.2}40%{opacity:1}}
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

  <!-- Sidebar (same as dashboard) -->
  <aside id="sidebar" class="sidebar">
    <button id="sidebarToggle" class="floating-toggle" title="Toggle menu" aria-label="Toggle sidebar">☰</button>
    <nav class="nav">
      <a href="dashboard.php" title="Home"><span class="icon">🏠</span><span class="label">Home</span></a>
      <a href="results.php" title="Results"><span class="icon">📊</span><span class="label">Results</span></a>
      <a href="candidate_info.php" title="Candidate Info"><span class="icon">👤</span><span class="label">Candidate Info</span></a>
      <a href="statistics.php" title="Statistics"><span class="icon">📈</span><span class="label">Statistics</span></a>
      <a href="voter_helpdesk.php" title="Helpdesk" class="active"><span class="icon">💬</span><span class="label">Helpdesk</span></a>
      <a href="about.php" title="About"><span class="icon">ℹ️</span><span class="label">About</span></a>
      <a href="logout.php" title="Logout"><span class="icon">➡️</span><span class="label">Logout</span></a>
    </nav>
  </aside>

  <!-- Main -->
  <main id="main" class="main">
    <div class="chat-card">
      <div class="chat-header">
        <div class="status-dot"></div>
        <div>
          <div style="font-weight:800">Helpdesk Chat</div>
          <div style="font-size:12px;color:var(--muted)">Signed in as Voter ID: <?= htmlspecialchars($voter_id) ?></div>
        </div>
      </div>

      <div class="chat-area">
        <div class="chat-scroll" id="chat"></div>
      </div>

      <div class="composer-wrap">
        <div id="typing" class="typing" style="display:none;">
          <span><?= htmlspecialchars($admin_name) ?> is typing</span>
          <span class="dots"><i></i><i></i><i></i></span>
        </div>
        <div class="composer">
          <div class="textbox">
            <input id="input" type="text" placeholder="Type your message and press Enter…" autocomplete="off" />
          </div>
          <button id="sendBtn" class="btn" aria-label="Send">Send</button>
        </div>
      </div>
    </div>
  </main>

  <script>
    // ===== Sidebar toggle + persistence (same as dashboard) =====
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

    // ===== Chat logic (same behavior) =====
    const SENDER_ID   = <?= $voter_id ?>;
    const RECEIVER_ID = <?= $admin_id ?>;
    const SENDER_TYPE = 'voter';

    const ME   = { name: <?= json_encode($voter_name) ?>,   avatar: <?= json_encode($voter_avatar) ?> };
    const THEM = { name: <?= json_encode($admin_name) ?>, avatar: <?= json_encode($admin_avatar) ?> };

    const chatEl  = document.getElementById('chat');
    const inputEl = document.getElementById('input');
    const sendBtn = document.getElementById('sendBtn');
    const typingEl= document.getElementById('typing');

    const fmtTime = (ts) => {
      const d = ts ? new Date(ts) : new Date();
      return d.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
    };
    const sameDay = (a,b) => {
      const da=new Date(a), db=new Date(b);
      return da.getFullYear()===db.getFullYear() && da.getMonth()===db.getMonth() && da.getDate()===db.getDate();
    };
    const fmtDay = (ts) => {
      const d=new Date(ts), today=new Date(), yest=new Date(Date.now()-86400000);
      if (sameDay(d,today)) return 'Today';
      if (sameDay(d,yest))  return 'Yesterday';
      return d.toLocaleDateString([], {month:'short', day:'numeric', year:'numeric'});
    };

    function el(tag, cls, html){ const x=document.createElement(tag); if(cls)x.className=cls; if(html!=null)x.innerHTML=html; return x; }

    function render(list){
      chatEl.innerHTML = '';
      let lastDay=null, lastAuthor=null;

      list.forEach((m, i) => {
        const ts = m.created_at || m.timestamp || new Date().toISOString();
        const day = fmtDay(ts);
        const isMe = (m.sender_type === SENDER_TYPE);

        if (day !== lastDay){
          chatEl.appendChild(el('div','day-sep', day));
          lastDay = day; lastAuthor = null;
        }

        const row = el('div','row ' + (isMe?'me':'them') + ' ' + (lastAuthor===m.sender_type?'':'start'));
        if (i === list.length-1 || list[i+1].sender_type !== m.sender_type) row.classList.add('end');

        if (!isMe){
          const av = el('img','avatar'); av.src = THEM.avatar; av.alt = THEM.name; row.appendChild(av);
        }

        const b = el('div','bubble');
        const safe = (m.message||'').toString().replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;");
        b.innerHTML = `<div>${safe}</div><div class="meta"><span>${fmtTime(ts)}</span>${isMe?'<span class="ticks">✓✓</span>':''}</div>`;
        row.appendChild(b);

        chatEl.appendChild(row);
        lastAuthor = m.sender_type;
      });

      chatEl.scrollTop = chatEl.scrollHeight;
    }

    async function fetchMessages(){
      try{
        const res = await fetch(`fetch_messages.php?sender_id=${SENDER_ID}&receiver_id=${RECEIVER_ID}`);
        const data = res.ok ? await res.json() : [];
        render(data);
      }catch(e){ console.error(e); }
    }

    function startPolling(){ fetchMessages(); setInterval(fetchMessages, 2500); }
    startPolling();

    let sending = false;
    function showTyping(){ typingEl.style.display='flex'; setTimeout(()=>typingEl.style.display='none', 1800); }

    async function sendMessage(){
      const text = inputEl.value.trim();
      if (!text || sending) return;
      sending = true; sendBtn.disabled = true;

      try{
        await fetch('insert_message.php', {
          method:'POST', headers:{'Content-Type':'application/json'},
          body: JSON.stringify({ sender_id:SENDER_ID, receiver_id:RECEIVER_ID, sender_type:SENDER_TYPE, message:text })
        });
        inputEl.value=''; showTyping(); fetchMessages();
      }catch(e){
        alert('Failed to send. Please try again.'); console.error(e);
      }finally{
        sending=false; sendBtn.disabled=false; inputEl.focus();
      }
    }

    inputEl.addEventListener('keydown', e => { if (e.key==='Enter'){ e.preventDefault(); sendMessage(); }});
    sendBtn.addEventListener('click', sendMessage);
  </script>
</body>
</html>


