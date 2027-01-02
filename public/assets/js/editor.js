(() => {
const editor = document.getElementById('editor'),
      title = document.getElementById('doc-title'),
      status = document.getElementById('save-status'),
      words = document.getElementById('word-count'),
      collab = document.getElementById('collab-status'),
      online = document.getElementById('online-status');
let id = window.DOC_ID,
    localKey = new URLSearchParams(location.search).get('local') || String(id || ('new-' + Date.now())),
    ws = null, timer = null, remote = false;

function clean(html) {
  const doc = new DOMParser().parseFromString(String(html || ''), 'text/html');
  const ok = ['B','I','U','S','STRONG','EM','BR','DIV','P','SPAN','UL','OL','LI','H1','H2','H3','BLOCKQUOTE','FONT','A','IMG','SUB','SUP'];
  const rules = {
    SPAN: { 'data-ref': /^[A-Za-z0-9%\-_.!~*'()]+$/, contenteditable: /^false$/ },
    DIV: { 'data-bib': /^1$/, contenteditable: /^false$/ },
    FONT: { face: /^[\w\s,"'-]+$/, size: /^[1-7]$/, color: /^(#[0-9a-f]{6}|rgb\([\d, ]+\))$/i, style: /^font-size:\s*\d{1,2}px;?$/ },
    A: { href: /^(https?:|mailto:)/i },
    IMG: { src: /^data:image\/(png|jpeg|gif|webp);base64,[a-z0-9+\/=]+$/i }
  };
  doc.body.querySelectorAll('*').forEach(el => {
    if (['SCRIPT','STYLE'].includes(el.tagName)) return el.remove();
    if (!ok.includes(el.tagName)) return el.replaceWith(el.textContent);
    [...el.attributes].forEach(a => {
      const rule = rules[el.tagName]?.[a.name];
      if (!rule || !rule.test(a.value)) el.removeAttribute(a.name);
    });
    if (el.tagName === 'A') { el.target = '_blank'; el.rel = 'noopener noreferrer'; }
  });
  return doc.body.innerHTML;
}

function count() {
  const t = editor.innerText.trim();
  words.textContent = (t ? t.split(/\s+/).length : 0) + ' words';
}

async function saveLocal() {
  if (remote) return;
  const d = { id, localKey, title: title.value.trim() || 'Untitled document', content: editor.innerHTML, dirty: true };
  await LocalDocs.put(d);
  status.textContent = 'Saved on this device';
  document.getElementById('last-saved').textContent = 'Saved ' + new Date().toLocaleTimeString();
  if (id && ws && ws.readyState === 1) ws.send(JSON.stringify({ type: 'update', title: d.title, content: d.content }));
}

async function sync() {
  if (!navigator.onLine) { status.textContent = 'Offline — saved locally'; return; }
  status.textContent = 'Syncing…';
  try {
    const old = await LocalDocs.get(localKey);
    if (!window.APP_CSRF) throw new Error('CSRF token missing. Please refresh the page.');
    const apiUrl = new URL(APP_CONFIG.API_BASE.replace(/\/$/, '') + '/documents.php', location.href);
    if (apiUrl.origin !== location.origin) throw new Error('API and editor must use the same website origin.');

    const response = await fetch(apiUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.APP_CSRF },
      body: JSON.stringify({ id, title: title.value.trim() || 'Untitled document', content: editor.innerHTML })
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || !result.document) throw new Error(result.error || 'Server save failed (' + response.status + ')');

    id = Number(result.document.id);
    window.WS_TOKEN = result.ws_token;
    await LocalDocs.markSynced(old?.localKey || localKey, result.document).catch(() => {});
    localKey = String(id);
    history.replaceState({}, '', 'editor.php?id=' + id);
    status.textContent = 'Synced to server';
    if (!ws || ws.readyState > 1) connect();
  } catch (error) {
    console.error('Document synchronization error:', error);
    status.textContent = 'Saved locally; ' + error.message;
  }
}

function showRemote(html) {
  const s = getSelection();
  let pos = null;
  if (document.activeElement === editor && s.rangeCount) {
    const r = document.createRange();
    r.selectNodeContents(editor);
    r.setEnd(s.anchorNode, s.anchorOffset);
    pos = r.toString().length;
  }
  editor.innerHTML = html;
  if (pos === null) return;
  const walker = document.createTreeWalker(editor, NodeFilter.SHOW_TEXT);
  let node;
  while ((node = walker.nextNode())) {
    if (pos <= node.length) return s.collapse(node, pos);
    pos -= node.length;
  }
  s.selectAllChildren(editor);
  s.collapseToEnd();
}

function connect() {
  if (!id || !navigator.onLine) { collab.textContent = 'Live updates available after online save.'; return; }
  try {
    ws = new WebSocket(APP_CONFIG.REALTIME_WS_URL + '/ws/' + id + '?token=' + encodeURIComponent(window.WS_TOKEN || ''));
    ws.onopen = () => collab.textContent = 'Live connection active';
    ws.onclose = () => collab.textContent = 'Live connection disconnected';
    ws.onerror = () => collab.textContent = 'Live service unavailable';
    ws.onmessage = e => {
      let m;
      try { m = JSON.parse(e.data); } catch (_) { return; }
      if (m.type !== 'update') return;
      remote = true;
      if (document.activeElement !== title) title.value = m.title;
      if (document.activeElement !== editor) editor.innerHTML = clean(m.content);
      remote = false;
      count();
      status.textContent = 'Updated by another collaborator';
    };
  } catch (_) { collab.textContent = 'Live service unavailable'; }
}

function changed() { clearTimeout(timer); timer = setTimeout(saveLocal, 300); }
editor.addEventListener('input', () => { count(); changed(); });
title.addEventListener('input', changed);
document.getElementById('save-button').addEventListener('click', async () => { await saveLocal(); await sync(); });
document.getElementById('sync-button').addEventListener('click', sync);
addEventListener('online', () => { online.style.color = 'green'; sync(); });
addEventListener('offline', () => { online.style.color = 'orange'; status.textContent = 'Offline — saved locally'; });

(async () => {
  if (window.INITIAL_DOC) {
    const d = window.INITIAL_DOC;
    title.value = d.title;
    editor.innerHTML = clean(d.content);
    id = Number(d.id);
    localKey = String(id);
    await LocalDocs.put({ id, localKey, title: d.title, content: d.content, dirty: false });
    connect();
  } else {
    const d = await LocalDocs.get(localKey);
    if (d) { title.value = d.title; editor.innerHTML = clean(d.content); }
    if (navigator.onLine) await sync();
  }
  count();
  if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js').catch(() => {});
})();
})();