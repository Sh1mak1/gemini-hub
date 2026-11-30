<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Story Chat</title>
  <style>
    :root {
      --bg: #0f1115;
      --panel: #171a21;
      --text: #e8eaed;
      --muted: #9aa0a6;
      --user: #2b5278;
      --assistant: #2a2f3a;
      --accent: #8ab4f8;
      --danger: #f28b82;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: "Hiragino Sans", "Noto Sans JP", sans-serif;
      background: linear-gradient(180deg, #12141a, #0b0d11);
      color: var(--text);
      min-height: 100dvh;
      display: flex;
      flex-direction: column;
    }
    header {
      padding: 12px 16px;
      background: rgba(23, 26, 33, 0.92);
      border-bottom: 1px solid #2a2f3a;
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      align-items: center;
    }
    header select {
      flex: 1;
      min-width: 0;
      max-width: 160px;
      background: #0f1115;
      border: 1px solid #2a2f3a;
      color: var(--text);
      border-radius: 10px;
      padding: 10px 12px;
      font: inherit;
    }
    header button, #composer button {
      background: var(--accent);
      color: #0b0d11;
      border: 0;
      border-radius: 10px;
      padding: 10px 14px;
      font-weight: 700;
      cursor: pointer;
    }
    header button.secondary {
      background: #2a2f3a;
      color: var(--text);
    }
    #hint {
      width: 100%;
      font-size: 12px;
      color: var(--muted);
      line-height: 1.4;
    }
    #chatPicker {
      flex: 1;
      overflow-y: auto;
      padding: 12px 16px 20px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    #chatPicker.hidden, #thread.hidden, #composer.hidden { display: none; }
    .chat-row {
      width: 100%;
      text-align: left;
      border: 1px solid #2a2f3a;
      border-radius: 14px;
      background: var(--panel);
      color: var(--text);
      padding: 12px 14px;
      cursor: pointer;
      font: inherit;
    }
    .chat-row:hover, .chat-row:focus {
      border-color: var(--accent);
      outline: none;
    }
    .chat-row.active {
      border-color: var(--accent);
      box-shadow: inset 0 0 0 1px var(--accent);
    }
    .chat-row-top {
      display: flex;
      justify-content: space-between;
      gap: 8px;
      align-items: baseline;
      margin-bottom: 6px;
    }
    .chat-row-title {
      font-weight: 700;
      font-size: 14px;
    }
    .chat-row-meta {
      color: var(--muted);
      font-size: 11px;
      white-space: nowrap;
    }
    .chat-row-preview {
      color: var(--muted);
      font-size: 13px;
      line-height: 1.5;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
      white-space: pre-wrap;
      word-break: break-word;
    }
    .chat-row-preview.empty {
      font-style: italic;
    }
    #emptyList {
      color: var(--muted);
      font-size: 14px;
      padding: 24px 8px;
      text-align: center;
    }
    #thread {
      flex: 1;
      display: flex;
      flex-direction: column;
      min-height: 0;
    }
    #messages {
      flex: 1;
      overflow-y: auto;
      padding: 16px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .bubble {
      max-width: 96%;
      padding: 12px 14px;
      border-radius: 16px;
      white-space: pre-wrap;
      line-height: 1.65;
      word-break: break-word;
    }
    .bubble.user {
      align-self: flex-end;
      background: var(--user);
      max-width: 92%;
    }
    .bubble.assistant {
      align-self: flex-start;
      background: var(--assistant);
    }
    body.mode-writer .bubble.assistant {
      max-width: 100%;
      border-radius: 12px;
      font-size: 15px;
    }
    .bubble.pending { color: var(--muted); font-style: italic; }
    .bubble.error { color: var(--danger); }
    #composer {
      display: flex;
      gap: 8px;
      padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
      background: rgba(23, 26, 33, 0.96);
      border-top: 1px solid #2a2f3a;
      align-items: flex-end;
    }
    #composer textarea {
      flex: 1;
      resize: vertical;
      min-height: 48px;
      max-height: 40dvh;
      background: #0f1115;
      border: 1px solid #2a2f3a;
      color: var(--text);
      border-radius: 12px;
      padding: 12px;
      font: inherit;
    }
    body.mode-writer #composer textarea {
      min-height: 110px;
    }
    .status {
      padding: 0 16px 8px;
      color: var(--muted);
      font-size: 12px;
    }
    .topbar {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 16px;
      background: rgba(15, 17, 21, 0.96);
      border-bottom: 1px solid #2a2f3a;
    }
    .topbar h1 {
      margin: 0;
      font-size: 16px;
      font-weight: 700;
      letter-spacing: 0.02em;
    }
    .menu-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 40px;
      height: 40px;
      border: 1px solid #2a2f3a;
      border-radius: 10px;
      background: #171a21;
      color: var(--text);
      padding: 0;
      cursor: pointer;
    }
    .menu-btn svg { width: 22px; height: 22px; }
    .hub-menu {
      display: none;
      padding: 8px 12px 12px;
      background: rgba(23, 26, 33, 0.98);
      border-bottom: 1px solid #2a2f3a;
    }
    .hub-menu.open { display: block; }
    .hub-menu a {
      display: block;
      padding: 12px 10px;
      color: var(--text);
      text-decoration: none;
      border-radius: 10px;
      font-size: 15px;
    }
    .hub-menu a:hover, .hub-menu a:focus {
      background: #2a2f3a;
      outline: none;
    }
    .hub-menu a.current {
      color: var(--accent);
      font-weight: 700;
    }
  </style>
</head>
<body>
  <div class="topbar">
    <button type="button" id="menuBtn" class="menu-btn" aria-label="メニュー" aria-expanded="false" aria-controls="hubMenu">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
        <path d="M4 6h16M4 12h16M4 18h16" />
      </svg>
    </button>
    <h1>Story</h1>
  </div>
  <nav id="hubMenu" class="hub-menu" aria-label="アプリメニュー">
    <a href="{{ route('tasks.index') }}">タスク</a>
    <a href="{{ route('learning.index') }}">学習</a>
    <a href="{{ route('story.ui') }}" class="current" aria-current="page">Story</a>
    <a href="{{ route('debug.logs') }}">ログ</a>
    <a href="{{ route('debug.database') }}">DB</a>
    <a href="{{ route('debug.tourism') }}">周辺案内</a>
    <a href="{{ route('debug.contact') }}">Stray Signal</a>
  </nav>
  <header>
    <select id="storySelect" aria-label="テンプレ">
      <option value="writer">writer（Tavo）</option>
      <option value="demo">demo</option>
    </select>
    <button id="newBtn" type="button">新規</button>
    <button id="listBtn" type="button" class="secondary">一覧</button>
    <div id="hint">新規はテンプレ複製。一覧のプレビューは最初の入力です。</div>
  </header>
  <div id="status" class="status">読込中…</div>
  <div id="chatPicker" aria-label="物語一覧"></div>
  <div id="thread" class="hidden">
    <div id="messages"></div>
  </div>
  <form id="composer" class="hidden">
    <textarea id="text" rows="4" placeholder="キャラ名・状況・動作の順（最初→最後）を指示"></textarea>
    <button type="submit">送信</button>
  </form>
  <script>
    const API_BASE = '/story';
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const STORIES = {
      writer: {
        hint: '新規はテンプレ複製。一覧のプレビューは最初の入力です。',
        placeholder: 'キャラ名・状況・動作の順（最初→最後）を指示',
        modeClass: 'mode-writer',
      },
      demo: {
        hint: 'demo: 短い吹き出し確認用。プレビューは最初の入力です。',
        placeholder: 'メッセージ',
        modeClass: 'mode-demo',
      },
    };

    const els = {
      menuBtn: document.getElementById('menuBtn'),
      hubMenu: document.getElementById('hubMenu'),
      storySelect: document.getElementById('storySelect'),
      newBtn: document.getElementById('newBtn'),
      listBtn: document.getElementById('listBtn'),
      hint: document.getElementById('hint'),
      status: document.getElementById('status'),
      chatPicker: document.getElementById('chatPicker'),
      thread: document.getElementById('thread'),
      messages: document.getElementById('messages'),
      composer: document.getElementById('composer'),
      text: document.getElementById('text'),
    };

    els.menuBtn.addEventListener('click', () => {
      const open = els.hubMenu.classList.toggle('open');
      els.menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    const saved = JSON.parse(localStorage.getItem('storyChat') || '{}');
    if (saved.storyId && STORIES[saved.storyId]) els.storySelect.value = saved.storyId;

    let pollTimer = null;
    let chatIndex = [];
    let currentChatId = saved.chatId || '';

    function templateKindFromId(id) {
      if (!id) return els.storySelect.value || 'writer';
      if (id.startsWith('demo_') || id === 'demo') return 'demo';
      return 'writer';
    }

    function applyStoryUi(kind) {
      const key = kind in STORIES ? kind : 'writer';
      const conf = STORIES[key];
      document.body.classList.remove('mode-writer', 'mode-demo');
      document.body.classList.add(conf.modeClass);
      els.hint.textContent = conf.hint;
      els.text.placeholder = conf.placeholder;
      els.storySelect.value = key;
    }

    function saveLocal() {
      localStorage.setItem('storyChat', JSON.stringify({
        chatId: currentChatId,
        storyId: els.storySelect.value,
      }));
    }

    function apiHeaders() {
      return {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CSRF,
        'X-Requested-With': 'XMLHttpRequest',
      };
    }

    function apiFetch(url, options = {}) {
      return fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers: { ...apiHeaders(), ...(options.headers || {}) },
      });
    }

    function formatUpdatedAt(iso) {
      if (!iso) return '';
      const d = new Date(iso);
      if (Number.isNaN(d.getTime())) return '';
      const mm = String(d.getMonth() + 1).padStart(2, '0');
      const dd = String(d.getDate()).padStart(2, '0');
      const hh = String(d.getHours()).padStart(2, '0');
      const mi = String(d.getMinutes()).padStart(2, '0');
      return mm + '/' + dd + ' ' + hh + ':' + mi;
    }

    function showList() {
      els.chatPicker.classList.remove('hidden');
      els.thread.classList.add('hidden');
      els.composer.classList.add('hidden');
      renderChatList();
      els.status.textContent = chatIndex.length
        ? '物語を選ぶか、新規で開始'
        : '「新規」でチャットを開始してください';
    }

    function showThread() {
      els.chatPicker.classList.add('hidden');
      els.thread.classList.remove('hidden');
      els.composer.classList.remove('hidden');
    }

    function renderChatList() {
      els.chatPicker.innerHTML = '';
      if (!chatIndex.length) {
        const empty = document.createElement('div');
        empty.id = 'emptyList';
        empty.textContent = 'まだ物語がありません。「新規」から始めてください。';
        els.chatPicker.appendChild(empty);
        return;
      }
      for (const chat of chatIndex) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'chat-row' + (chat.id === currentChatId ? ' active' : '');
        btn.dataset.id = chat.id;

        const top = document.createElement('div');
        top.className = 'chat-row-top';
        const title = document.createElement('div');
        title.className = 'chat-row-title';
        title.textContent = (chat.title || chat.id) + ' · ' + (chat.kind || templateKindFromId(chat.id));
        const meta = document.createElement('div');
        meta.className = 'chat-row-meta';
        meta.textContent = formatUpdatedAt(chat.updated_at);
        top.appendChild(title);
        top.appendChild(meta);

        const preview = document.createElement('div');
        preview.className = 'chat-row-preview' + (chat.preview ? '' : ' empty');
        preview.textContent = chat.preview || '（まだ入力なし）';

        btn.appendChild(top);
        btn.appendChild(preview);
        btn.addEventListener('click', () => {
          loadChat(chat.id).catch((e) => { els.status.textContent = String(e); });
        });
        els.chatPicker.appendChild(btn);
      }
    }

    async function refreshChatList() {
      const res = await apiFetch(API_BASE + '/api/chats');
      if (res.status === 401 || res.status === 403) {
        els.status.textContent = 'ログインが必要です（owner のみ）';
        return false;
      }
      if (!res.ok) throw new Error('list failed: ' + res.status);
      const data = await res.json();
      chatIndex = data.chats || [];
      return true;
    }

    function renderMessages(chat) {
      els.messages.innerHTML = '';
      for (const msg of (chat.messages || [])) {
        const div = document.createElement('div');
        div.className = 'bubble ' + msg.role;
        if (msg.status === 'pending' || msg.status === 'running') {
          div.classList.add('pending');
          div.textContent = msg.text || '執筆中…（長文は数分かかることがあります）';
        } else if (msg.status === 'error') {
          div.classList.add('error');
          div.textContent = msg.text || 'エラー';
        } else {
          div.textContent = msg.text || '';
        }
        els.messages.appendChild(div);
      }
      els.messages.scrollTop = els.messages.scrollHeight;
    }

    async function loadChat(id) {
      id = (id || '').trim();
      if (!id) {
        showList();
        return;
      }
      applyStoryUi(templateKindFromId(id));
      const res = await apiFetch(API_BASE + '/api/chats/' + encodeURIComponent(id));
      if (res.status === 404) {
        els.status.textContent = 'チャットが見つかりません: ' + id;
        currentChatId = '';
        saveLocal();
        showList();
        return;
      }
      if (res.status === 401 || res.status === 403) {
        els.status.textContent = 'ログインが必要です（owner のみ）';
        return;
      }
      if (!res.ok) throw new Error('load failed: ' + res.status);
      const data = await res.json();
      currentChatId = data.chat.id;
      saveLocal();
      showThread();
      renderMessages(data.chat);
      const sid = data.chat.story_chat_id || id;
      els.status.textContent = 'chat: ' + data.chat.id + ' / dir: ' + sid;
      const pending = (data.chat.messages || []).find(m => m.job_id && (m.status === 'pending' || m.status === 'running'));
      if (pending) pollJob(pending.job_id);
    }

    async function createNewChat() {
      const template = els.storySelect.value in STORIES ? els.storySelect.value : 'writer';
      els.status.textContent = '新規作成中…';
      const res = await apiFetch(API_BASE + '/api/chats', {
        method: 'POST',
        body: JSON.stringify({ template }),
      });
      if (!res.ok) {
        els.status.textContent = '新規失敗: ' + res.status;
        return;
      }
      const data = await res.json();
      await refreshChatList();
      await loadChat(data.chat.id);
    }

    async function pollJob(jobId) {
      if (pollTimer) clearInterval(pollTimer);
      pollTimer = setInterval(async () => {
        try {
          const res = await apiFetch(API_BASE + '/api/jobs/' + encodeURIComponent(jobId));
          if (!res.ok) return;
          const data = await res.json();
          const st = data.job.status;
          els.status.textContent = 'job: ' + st;
          if (st === 'done' || st === 'error') {
            clearInterval(pollTimer);
            pollTimer = null;
            await loadChat(currentChatId);
            await refreshChatList();
          }
        } catch (e) {}
      }, 2500);
    }

    els.storySelect.addEventListener('change', () => {
      applyStoryUi(els.storySelect.value);
      saveLocal();
    });
    els.newBtn.addEventListener('click', () => createNewChat().catch(e => els.status.textContent = String(e)));
    els.listBtn.addEventListener('click', async () => {
      if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
      }
      await refreshChatList();
      showList();
      saveLocal();
    });
    els.composer.addEventListener('submit', async (e) => {
      e.preventDefault();
      const text = els.text.value.trim();
      if (!text) return;
      if (!currentChatId) {
        await createNewChat();
        if (!currentChatId) return;
      }
      saveLocal();
      els.text.value = '';
      els.status.textContent = '送信中…';
      const res = await apiFetch(API_BASE + '/api/chats/' + encodeURIComponent(currentChatId) + '/messages', {
        method: 'POST',
        body: JSON.stringify({ text }),
      });
      if (!res.ok) {
        els.status.textContent = '送信失敗: ' + res.status;
        return;
      }
      const data = await res.json();
      showThread();
      renderMessages(data.chat);
      await refreshChatList();
      pollJob(data.job.id);
    });

    applyStoryUi(els.storySelect.value);
    (async () => {
      const ok = await refreshChatList();
      if (!ok) return;
      if (currentChatId && chatIndex.some((c) => c.id === currentChatId)) {
        await loadChat(currentChatId);
      } else {
        currentChatId = '';
        saveLocal();
        showList();
      }
    })().catch(e => els.status.textContent = String(e));
  </script>
</body>
</html>
