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
    header input, header select {
      flex: 1;
      min-width: 0;
      background: #0f1115;
      border: 1px solid #2a2f3a;
      color: var(--text);
      border-radius: 10px;
      padding: 10px 12px;
      font: inherit;
    }
    header select.kind { max-width: 140px; flex: 0 0 auto; }
    header select.chats { flex: 1 1 160px; }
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
    <a href="{{ route('story.ui') }}" class="current" aria-current="page">Story</a>
    <a href="{{ route('debug.logs') }}">ログ</a>
    <a href="{{ route('debug.database') }}">DB</a>
    <a href="{{ route('debug.tourism') }}">周辺案内</a>
    <a href="{{ route('debug.contact') }}">Stray Signal</a>
  </nav>
  <header>
    <select id="storySelect" class="kind" aria-label="テンプレ">
      <option value="writer">writer（Tavo）</option>
      <option value="demo">demo</option>
    </select>
    <select id="chatList" class="chats" aria-label="チャット一覧">
      <option value="">（チャットなし）</option>
    </select>
    <button id="newBtn" type="button">新規</button>
    <button id="loadBtn" type="button" class="secondary">読込</button>
    <input id="chatId" type="text" value="" placeholder="chat id（任意）" />
    <div id="hint">writer: 入力は「次の一幕の執筆指示」。小説本文が返ります（長文可）。</div>
  </header>
  <div id="status" class="status">読込中…</div>
  <div id="messages"></div>
  <form id="composer">
    <textarea id="text" rows="4" placeholder="キャラ名・状況・動作の順（最初→最後）を指示"></textarea>
    <button type="submit">送信</button>
  </form>
  <script>
    const API_BASE = '/story';
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const STORIES = {
      writer: {
        hint: '新規はテンプレ複製。並行チャットでも state/log は混ざりません。入力＝一幕の執筆指示。',
        placeholder: 'キャラ名・状況・動作の順（最初→最後）を指示',
        modeClass: 'mode-writer',
      },
      demo: {
        hint: 'demo: 短い吹き出し確認用。新規で独立ディレクトリが切られます。',
        placeholder: 'メッセージ',
        modeClass: 'mode-demo',
      },
    };

    const els = {
      menuBtn: document.getElementById('menuBtn'),
      hubMenu: document.getElementById('hubMenu'),
      storySelect: document.getElementById('storySelect'),
      chatList: document.getElementById('chatList'),
      newBtn: document.getElementById('newBtn'),
      chatId: document.getElementById('chatId'),
      loadBtn: document.getElementById('loadBtn'),
      hint: document.getElementById('hint'),
      status: document.getElementById('status'),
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
    if (saved.chatId) els.chatId.value = saved.chatId;

    let pollTimer = null;
    let chatIndex = [];

    function templateKindFromId(id) {
      if (id.startsWith('demo_') || id === 'demo') return 'demo';
      return 'writer';
    }

    function currentStoryId() {
      return (els.chatId.value.trim() || els.chatList.value || '');
    }

    function applyStoryUi() {
      const key = els.storySelect.value in STORIES ? els.storySelect.value : 'writer';
      const conf = STORIES[key];
      document.body.classList.remove('mode-writer', 'mode-demo');
      document.body.classList.add(conf.modeClass);
      els.hint.textContent = conf.hint;
      els.text.placeholder = conf.placeholder;
    }

    function saveLocal() {
      localStorage.setItem('storyChat', JSON.stringify({
        chatId: els.chatId.value,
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

    function renderChatList(selectedId) {
      const preferredKind = els.storySelect.value;
      const options = chatIndex.length
        ? chatIndex
        : [];
      els.chatList.innerHTML = '';
      if (!options.length) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = '（チャットなし → 新規）';
        els.chatList.appendChild(opt);
        return;
      }
      for (const chat of options) {
        const opt = document.createElement('option');
        opt.value = chat.id;
        const kind = templateKindFromId(chat.id);
        opt.textContent = (chat.title || chat.id) + (kind !== preferredKind ? ' [' + kind + ']' : '');
        els.chatList.appendChild(opt);
      }
      if (selectedId && options.some((c) => c.id === selectedId)) {
        els.chatList.value = selectedId;
      }
    }

    async function refreshChatList(selectedId) {
      const res = await apiFetch(API_BASE + '/api/chats');
      if (res.status === 401 || res.status === 403) {
        els.status.textContent = 'ログインが必要です（owner のみ）';
        return false;
      }
      if (!res.ok) throw new Error('list failed: ' + res.status);
      const data = await res.json();
      chatIndex = data.chats || [];
      renderChatList(selectedId || els.chatId.value);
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
      saveLocal();
      applyStoryUi();
      id = (id || currentStoryId()).trim();
      if (!id) {
        els.messages.innerHTML = '';
        els.status.textContent = '「新規」でチャットを開始するか、一覧から選んでください';
        return;
      }
      els.chatId.value = id;
      els.storySelect.value = templateKindFromId(id);
      applyStoryUi();
      const res = await apiFetch(API_BASE + '/api/chats/' + encodeURIComponent(id));
      if (res.status === 404) {
        els.status.textContent = 'チャットが見つかりません: ' + id;
        return;
      }
      if (res.status === 401 || res.status === 403) {
        els.status.textContent = 'ログインが必要です（owner のみ）';
        return;
      }
      if (!res.ok) throw new Error('load failed: ' + res.status);
      const data = await res.json();
      renderMessages(data.chat);
      renderChatList(data.chat.id);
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
      const id = data.chat.id;
      els.chatId.value = id;
      await refreshChatList(id);
      await loadChat(id);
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
            await loadChat();
          }
        } catch (e) {}
      }, 2500);
    }

    els.storySelect.addEventListener('change', () => {
      applyStoryUi();
      saveLocal();
      renderChatList(els.chatId.value);
    });

    els.chatList.addEventListener('change', () => {
      const id = els.chatList.value;
      if (!id) return;
      els.chatId.value = id;
      loadChat(id).catch(e => els.status.textContent = String(e));
    });

    els.newBtn.addEventListener('click', () => createNewChat().catch(e => els.status.textContent = String(e)));
    els.loadBtn.addEventListener('click', () => loadChat().catch(e => els.status.textContent = String(e)));
    els.composer.addEventListener('submit', async (e) => {
      e.preventDefault();
      const text = els.text.value.trim();
      if (!text) return;
      let id = currentStoryId();
      if (!id) {
        await createNewChat();
        id = currentStoryId();
        if (!id) return;
      }
      saveLocal();
      els.text.value = '';
      els.status.textContent = '送信中…';
      els.chatId.value = id;
      const res = await apiFetch(API_BASE + '/api/chats/' + encodeURIComponent(id) + '/messages', {
        method: 'POST',
        body: JSON.stringify({ text }),
      });
      if (!res.ok) {
        els.status.textContent = '送信失敗: ' + res.status;
        return;
      }
      const data = await res.json();
      renderMessages(data.chat);
      await refreshChatList(id);
      pollJob(data.job.id);
    });

    applyStoryUi();
    (async () => {
      const ok = await refreshChatList(saved.chatId);
      if (!ok) return;
      if (saved.chatId && chatIndex.some((c) => c.id === saved.chatId)) {
        await loadChat(saved.chatId);
      } else if (chatIndex.length) {
        await loadChat(chatIndex[0].id);
      } else {
        els.status.textContent = '「新規」でチャットを開始してください';
      }
    })().catch(e => els.status.textContent = String(e));
  </script>
</body>
</html>
