<?php
$page_title = 'Chat Box';
include 'header.php';

$complaint_number = isset($_GET['complaint']) ? htmlspecialchars($_GET['complaint']) : '';
?>

<div class="chatbox-grid">
  <aside class="chatbox-sidebar">
    <div class="chatbox-sidebar-header">
      <h3><i class="fas fa-comments"></i> Chat Box</h3>
      <input type="text" id="chatSearch" placeholder="Search complaint #" />
    </div>
    <div class="chatbox-thread-list" id="chatThreadList">
      <div class="chat-thread-empty">Loading conversations…</div>
    </div>
  </aside>

  <section class="chatbox-main">
    <?php if (!$complaint_number): ?>
      <div class="chatbox-empty">
        <i class="fas fa-comments"></i>
        <p>Select a conversation to start chatting</p>
        <div class="chat-help">
          <details>
            <summary><strong>How the chat works</strong></summary>
            <ul>
              <li>Conversations are grouped by complaint number (e.g., CCS2025101234).</li>
              <li>All messages are saved and reload automatically when you return.</li>
              <li>Real-time feel: new messages are fetched without reloading.</li>
              <li>Each message shows who sent it (Admin/Citizen) and a timestamp.</li>
              <li>Enter to send; Shift+Enter for newline; mobile-friendly layout.</li>
              <li>Click a complaint number on the left to open its conversation.</li>
            </ul>
          </details>
        </div>
      </div>
    <?php else: ?>
      <div class="chatbox-header">
        <div>
          <div class="chatbox-title">Complaint: <?php echo $complaint_number; ?></div>
          <small class="chatbox-sub">Citizen</small>
        </div>
        <span class="status-pill status-ok">Connected</span>
      </div>
      <div id="adminChatWindow" class="admin-chat-window" aria-live="polite" aria-relevant="additions"></div>
      <div id="adminChatError" class="chatbox-error" style="display:none;">Message not sent. Please try again.</div>
      <form id="adminChatForm" class="admin-chat-input" onsubmit="return adminSendChat(event)">
        <textarea id="adminChatMessage" placeholder="Type a message…" rows="1"></textarea>
        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i></button>
      </form>
    <?php endif; ?>
  </section>
</div>

<style>
.chatbox-grid {
  display: grid;
  grid-template-columns: 320px 1fr;
  gap: 1rem;
}

.chatbox-sidebar {
  background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
  border-radius: 15px;
  border: 1px solid rgba(58,90,64,0.1);
  box-shadow: 0 8px 25px rgba(0,0,0,0.08);
  position: sticky;
  top: 12px;
  height: calc(100vh - 140px);
  overflow: hidden;
}

.chatbox-sidebar-header {
  padding: 1rem;
  border-bottom: 1px solid #eee;
  background: linear-gradient(135deg, var(--bamboo-green) 0%, #27ae60 100%);
  color: white;
  border-radius: 15px 15px 0 0;
}

.chatbox-sidebar-header h3 {
  margin: 0 0 0.75rem;
  display:flex;
  gap:0.5rem;
  align-items:center;
  font-size: 1.1rem;
  font-weight: 600;
}

.chatbox-sidebar-header input {
  width: 100%;
  border: 2px solid rgba(255,255,255,0.3);
  border-radius: 10px;
  padding: 0.5rem 0.75rem;
  font-size: 0.9rem;
  background: rgba(255,255,255,0.2);
  color: white;
  backdrop-filter: blur(10px);
}

.chatbox-sidebar-header input::placeholder {
  color: rgba(255,255,255,0.7);
}

.chatbox-sidebar-header input:focus {
  outline: none;
  border-color: rgba(255,255,255,0.5);
  background: rgba(255,255,255,0.3);
}

.chatbox-thread-list {
  height: calc(100% - 100px);
  overflow-y: auto;
  padding: 0.5rem;
}

.chat-thread-empty {
  color: #666;
  padding: 2rem 1rem;
  text-align: center;
  font-style: italic;
}

.chat-thread {
  display: grid;
  grid-template-columns: auto 1fr auto;
  gap: 0.75rem;
  padding: 1rem;
  border-bottom: 1px solid #f1f1f1;
  cursor: pointer;
  border-radius: 10px;
  margin-bottom: 0.25rem;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.chat-thread::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 4px;
  background: linear-gradient(135deg, var(--bamboo-green) 0%, #27ae60 100%);
  opacity: 0;
  transition: opacity 0.3s ease;
}

.chat-thread:hover {
  background: linear-gradient(135deg, #e3f2fd 0%, #f8faf9 100%);
  transform: translateX(5px);
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.chat-thread:hover::before {
  opacity: 1;
}

.chat-thread.active {
  background: linear-gradient(135deg, #e8f5e8 0%, #f1f8e9 100%);
  border-left: 4px solid var(--bamboo-green);
}

.chat-thread .badge {
  font-size: 0.7rem;
  padding: 0.2rem 0.6rem;
  border-radius: 15px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  height: fit-content;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
}

.chat-thread .title {
  font-weight: 700;
  color: #2c3e50;
  font-size: 1rem;
  margin-bottom: 0.25rem;
}

.chat-thread .snippet {
  color:#666;
  font-size: 0.85rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  line-height: 1.3;
}

.chat-thread .time {
  color:#999;
  font-size: 0.75rem;
  align-self: flex-start;
}

.chatbox-main {
  background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
  border-radius: 15px;
  border: 1px solid rgba(58,90,64,0.1);
  box-shadow: 0 8px 25px rgba(0,0,0,0.08);
  padding: 1.5rem;
  display: grid;
  grid-template-rows: auto 1fr auto;
  min-height: calc(100vh - 140px);
}

.chatbox-empty {
  display:flex;
  flex-direction: column;
  align-items:center;
  justify-content:center;
  color:#666;
  gap: 1rem;
  text-align: center;
}

.chatbox-empty i {
  font-size: 3rem;
  opacity: 0.6;
  color: var(--bamboo-green);
}

.chatbox-empty p {
  font-size: 1.1rem;
  margin: 0;
}

.chatbox-header {
  display:flex;
  align-items:center;
  justify-content: space-between;
  padding: 0.5rem 0 1rem;
  border-bottom: 2px solid #eee;
  margin-bottom: 1rem;
  background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
  border-radius: 10px;
  padding: 1rem;
}

.chatbox-title {
  font-weight: 800;
  color:#2c3e50;
  font-size: 1.2rem;
}

.chatbox-sub {
  color:#888;
  font-size: 0.9rem;
}

.admin-chat-window {
  background: linear-gradient(135deg, #fafafa 0%, #f8f9fa 100%);
  border: 2px solid #e0e0e0;
  border-radius: 15px;
  padding: 1rem;
  overflow-y:auto;
  max-height: 500px;
  box-shadow: inset 0 2px 8px rgba(0,0,0,0.05);
}

.admin-chat-input {
  display:flex;
  gap:0.75rem;
  margin-top:1rem;
  background: white;
  padding: 1rem;
  border-radius: 15px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.admin-chat-input textarea {
  flex:1;
  border: 2px solid #e0e0e0;
  border-radius: 12px;
  padding: 0.75rem;
  resize:none;
  max-height: 120px;
  font-size: 1rem;
  transition: border-color 0.3s ease;
}

.admin-chat-input textarea:focus {
  outline: none;
  border-color: var(--bamboo-green);
  box-shadow: 0 0 0 3px rgba(58, 90, 64, 0.1);
}

.admin-chat-input button {
  background: linear-gradient(135deg, var(--bamboo-green) 0%, #27ae60 100%);
  border: none;
  border-radius: 12px;
  padding: 0.75rem 1rem;
  color: white;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 2px 8px rgba(58, 90, 64, 0.3);
}

.admin-chat-input button:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 15px rgba(58, 90, 64, 0.4);
}

.admin-chat-input button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

.status-pill {
  padding: 8px 12px;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status-ok {
  background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
  color: white;
  box-shadow: 0 2px 8px rgba(39, 174, 96, 0.3);
}

.chatbox-error {
  color:#dc3545;
  font-size:0.9rem;
  margin: 0.5rem 0;
  padding: 0.5rem;
  background: #f8d7da;
  border: 1px solid #f5c6cb;
  border-radius: 8px;
}

.admin-chat-message {
  display:flex;
  margin-bottom: 1rem;
  animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

.admin-chat-message .bubble {
  max-width: 75%;
  padding: 12px 16px;
  border-radius: 18px;
  font-size: 0.95rem;
  line-height: 1.4;
  position: relative;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.admin-chat-message.admin {
  justify-content:flex-end;
}

.admin-chat-message.admin .bubble {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border-bottom-right-radius: 4px;
}

.admin-chat-message.admin .bubble::after {
  content: '';
  position: absolute;
  bottom: 0;
  right: -8px;
  width: 0;
  height: 0;
  border-left: 8px solid #764ba2;
  border-bottom: 8px solid transparent;
}

.admin-chat-message.user .bubble {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: white;
  border-bottom-left-radius: 4px;
}

.admin-chat-message.user .bubble::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: -8px;
  width: 0;
  height: 0;
  border-right: 8px solid #f5576c;
  border-bottom: 8px solid transparent;
}

.admin-chat-meta {
  font-size: 0.75rem;
  color: rgba(255,255,255,0.8);
  margin-top: 4px;
  font-weight: 500;
}

.chat-help {
  margin-top: 1rem;
  max-width: 400px;
}

.chat-help details {
  background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
  border: 1px solid #e0e0e0;
  border-radius: 12px;
  padding: 1rem;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.chat-help summary {
  cursor: pointer;
  font-weight: 600;
  color: var(--bamboo-green);
}

.chat-help ul {
  margin: 0.75rem 0 0 1.5rem;
  padding: 0;
}

.chat-help li {
  margin-bottom: 0.5rem;
  line-height: 1.4;
}

@media (max-width: 1024px) {
  .chatbox-grid {
    grid-template-columns: 1fr;
    gap: 1.5rem;
  }

  .chatbox-sidebar {
    position: relative;
    height: auto;
    max-height: 40vh;
  }

  .chatbox-thread-list {
    height: auto;
    max-height: 35vh;
  }

  .chatbox-main {
    min-height: auto;
  }
}

@media (max-width: 768px) {
  .chatbox-header {
    flex-direction: column;
    gap: 0.5rem;
    align-items: flex-start;
  }

  .admin-chat-input {
    flex-direction: column;
  }

  .admin-chat-input textarea {
    min-height: 80px;
  }
}
</style>

<script>
let adminLastMsgId = 0;

function adminFormatTime(ts) {
  try { const d = new Date(ts.replace(' ', 'T')); return d.toLocaleString(); } catch (_) { return ts; }
}

function sanitize(s){ return (s||'').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

function appendAdminMessage(msg) {
  const win = document.getElementById('adminChatWindow');
  if (!win) return;
  const div = document.createElement('div');
  const who = msg.sender_type === 'admin' ? 'admin' : 'user';
  div.className = `admin-chat-message ${who}`;
  const bubble = document.createElement('div');
  bubble.className = 'bubble';
  const safe = sanitize(msg.message);
  const content = safe.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer">$1<\/a>');
  const label = who === 'admin' ? 'Admin' : 'Citizen';
  const meta = msg.created_at ? `<div class=\"admin-chat-meta\">${label} • ${adminFormatTime(msg.created_at)}</div>` : '';
  bubble.innerHTML = `${content} ${meta}`;
  div.appendChild(bubble);
  win.appendChild(div);
  const nearBottom = win.scrollHeight - win.scrollTop - win.clientHeight < 80;
  if (nearBottom) win.scrollTop = win.scrollHeight;
}

async function fetchThreads() {
  const list = document.getElementById('chatThreadList');
  try {
    const res = await fetch('../chat_admin_api.php?action=list');
    const data = await res.json();
    if (!Array.isArray(data.conversations) || data.conversations.length === 0) {
      list.innerHTML = '<div class="chat-thread-empty">No conversations yet</div>';
      return;
    }
    list.innerHTML = '';
    const current = '<?php echo $complaint_number; ?>';
    data.conversations.forEach(c => {
      const item = document.createElement('div');
      item.className = 'chat-thread';
      const who = c.sender_type === 'admin' ? 'Admin' : 'Citizen';
      const time = (c.created_at || '').replace('T',' ').slice(0,16);
      item.innerHTML = `
        <div class="badge">${who}</div>
        <div>
          <div class="title">${sanitize(c.complaint_number)}</div>
          <div class="snippet">${sanitize(c.message)}</div>
        </div>
        <div class="time">${time}</div>
      `;
      if (c.complaint_number === current) item.style.background = '#eef6ee';
      item.addEventListener('click', ()=>{
        window.location.href = `chat.php?complaint=${encodeURIComponent(c.complaint_number)}`;
      });
      list.appendChild(item);
    });
  } catch {
    list.innerHTML = '<div class="chat-thread-empty">Failed to load conversations</div>';
  }
}

async function fetchMessages() {
  const cnum = '<?php echo $complaint_number; ?>';
  if (!cnum) return;
  try {
    const res = await fetch(`../chat_api.php?action=list&complaint=${encodeURIComponent(cnum)}&since_id=${adminLastMsgId}`);
    const data = await res.json();
    if (Array.isArray(data.messages)) {
      data.messages.forEach(m => { appendAdminMessage(m); if (m.id > adminLastMsgId) adminLastMsgId = m.id; });
    }
  } catch {}
}

async function adminSendChat(e) {
  e.preventDefault();
  const box = document.getElementById('adminChatMessage');
  const text = (box.value || '').trim();
  if (!text) return false;
  const cnum = '<?php echo $complaint_number; ?>';
  box.value = ''; box.blur();
  const btn = document.querySelector('#adminChatForm button[type="submit"]');
  if (btn) btn.disabled = true;
  try {
    const res = await fetch(`../chat_api.php?action=send`, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ complaint: cnum, message: text }) });
    const out = await res.json().catch(()=>({}));
    const errEl = document.getElementById('adminChatError');
    if (!res.ok || (out && out.error)) {
      errEl.textContent = `Message not sent. ${out && out.error ? 'Reason: ' + out.error : ''}`;
      errEl.style.display = 'block';
    } else {
      errEl.style.display = 'none';
      fetchMessages();
    }
  } catch {
    document.getElementById('adminChatError').style.display = 'block';
  } finally {
    if (btn) btn.disabled = false; box.focus();
  }
  return false;
}

document.addEventListener('DOMContentLoaded', function(){
  fetchThreads();
  setInterval(fetchThreads, 15000);
  const search = document.getElementById('chatSearch');
  if (search) {
    search.addEventListener('input', function(){
      const q = search.value.toLowerCase();
      document.querySelectorAll('.chat-thread').forEach(el => {
        const txt = el.querySelector('.title')?.textContent.toLowerCase() || '';
        el.style.display = txt.includes(q) ? '' : 'none';
      });
    });
  }
  const box = document.getElementById('adminChatMessage');
  if (box) {
    box.addEventListener('keydown', function(e){
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); document.getElementById('adminChatForm').dispatchEvent(new Event('submit')); }
      setTimeout(()=>{ box.style.height='auto'; box.style.height = Math.min(box.scrollHeight, 120) + 'px'; },0);
    });
  }
  <?php if ($complaint_number): ?>
  fetchMessages();
  setInterval(fetchMessages, 3000);
  <?php endif; ?>
});
</script>

<?php include 'footer.php'; ?>


