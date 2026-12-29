(() => {
  const editor = document.getElementById('editor');
  const dialog = document.getElementById('cite-dialog');
  const form = document.getElementById('cite-form');
  const existing = document.getElementById('cite-existing');
  const fields = ['authors', 'year', 'title', 'source', 'url'];
  let saved = null;

  document.addEventListener('selectionchange', () => {
    const s = getSelection();
    if (s.rangeCount && editor.contains(s.anchorNode)) saved = s.getRangeAt(0).cloneRange();
  });

  const authorList = r => r.authors.split(';').map(a => a.trim()).filter(Boolean);
  const join = list => list.length < 2 ? list.join('') : list.slice(0, -1).join(', ') + ' and ' + list.at(-1);

  function inText(r) {
    const names = authorList(r).map(a => a.split(',')[0]);
    return '(' + (names.length > 3 ? names[0] + ' et al.' : join(names)) + ', ' + r.year + ')';
  }

  function sources() {
    const found = new Map();
    editor.querySelectorAll('span[data-ref]').forEach(span => {
      try { found.set(span.dataset.ref, JSON.parse(decodeURIComponent(span.dataset.ref))); } catch (_) {}
    });
    return [...found].sort((a, b) => a[1].authors.localeCompare(b[1].authors) || a[1].year.localeCompare(b[1].year));
  }

  function buildReferences() {
    editor.querySelectorAll('div[data-bib]').forEach(el => el.remove());
    const list = sources();
    if (!list.length) return;
    const box = document.createElement('div');
    box.setAttribute('data-bib', '1');
    box.setAttribute('contenteditable', 'false');
    const heading = document.createElement('h2');
    heading.textContent = 'References';
    box.append(heading);
    for (const [, r] of list) {
      const row = document.createElement('div');
      const title = document.createElement('i');
      title.textContent = r.title;
      row.append(join(authorList(r)) + ' (' + r.year + ') ', title, '.');
      if (r.source) row.append(' ' + r.source + '.');
      if (r.url) row.append(' Available at: ' + r.url + ' (Accessed: ' + r.accessed + ').');
      box.append(row);
    }
    editor.append(box);
  }

  document.getElementById('cite-button').addEventListener('click', () => {
    form.reset();
    existing.length = 1;
    for (const [data, r] of sources()) existing.add(new Option(inText(r) + ' ' + r.title, data));
    dialog.showModal();
  });

  existing.addEventListener('change', () => {
    const r = existing.value ? JSON.parse(decodeURIComponent(existing.value)) : {};
    fields.forEach(f => form.elements[f].value = r[f] || '');
  });

  document.getElementById('cite-cancel').addEventListener('click', () => dialog.close());

  form.addEventListener('submit', () => {
    const r = Object.fromEntries(fields.map(f => [f, form.elements[f].value.trim()]));
    const old = existing.value ? JSON.parse(decodeURIComponent(existing.value)) : null;
    r.accessed = old?.accessed || new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });

    const span = document.createElement('span');
    span.setAttribute('data-ref', encodeURIComponent(JSON.stringify(r)));
    span.setAttribute('contenteditable', 'false');
    span.textContent = inText(r);

    setTimeout(() => {
      editor.focus();
      let range = saved;
      if (!range || !editor.contains(range.startContainer)) {
        const line = document.createElement('div');
        editor.insertBefore(line, editor.querySelector('div[data-bib]'));
        range = document.createRange();
        range.selectNodeContents(line);
      }
      range.collapse(false);
      const space = document.createTextNode('\u00a0');
      range.insertNode(space);
      range.insertNode(span);
      range.setStartAfter(space);
      range.collapse(true);
      getSelection().removeAllRanges();
      getSelection().addRange(range);
      buildReferences();
      editor.dispatchEvent(new Event('input'));
    });
  });
})();