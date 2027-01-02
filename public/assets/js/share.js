(() => {
  const $ = id => document.getElementById(id);

  if (window.ROLE === 'viewer') {
    $('editor').contentEditable = 'false';
    $('doc-title').readOnly = true;
    document.querySelector('.format-bar').hidden = true;
    document.querySelector('.format-bar').style.display = 'none';
    $('save-button').hidden = $('sync-button').hidden = true;
  }

  async function call(data) {
    const r = await fetch('api/share.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.APP_CSRF },
      body: JSON.stringify({ id: window.DOC_ID, ...data })
    });
    const x = await r.json();
    $('share-message').textContent = r.ok ? '' : x.error;
    if (r.ok && x.people) show(x.people);
    return r.ok ? x : null;
  }

  function show(people) {
    $('share-people').replaceChildren(...people.map(p => {
      const li = document.createElement('li');
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.textContent = 'Remove';
      remove.onclick = () => call({ action: 'remove', email: p.email });
      li.append(p.email + ' (' + p.role + ') ', remove);
      return li;
    }));
  }

  $('share-button')?.addEventListener('click', () => { $('share-dialog').showModal(); call({ action: 'list' }); });
  $('share-close').onclick = () => $('share-dialog').close();

  $('share-add').onclick = async () => {
    const email = $('share-email').value.trim();
    if (!await call({ action: 'add', email, role: $('share-role').value })) return;
    const link = new URL('editor.php?id=' + window.DOC_ID, location.href).href;
    $('share-gmail').href = 'https://mail.google.com/mail/?view=cm&fs=1&to=' + encodeURIComponent(email) +
      '&su=' + encodeURIComponent('A document was shared with you') +
      '&body=' + encodeURIComponent('Log in or register with this email, then open: ' + link);
    $('share-gmail').hidden = false;
  };

  $('link-create').onclick = async () => {
    const x = await call({ action: 'link', role: $('link-role').value });
    if (x) { $('link-output').value = new URL(x.link, location.href).href; $('link-output').select(); }
  };
  $('link-reset').onclick = async () => { await call({ action: 'reset' }); $('link-output').value = ''; };
})();