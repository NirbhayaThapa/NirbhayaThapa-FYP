(() => {
  const editor = document.getElementById('editor');
  const file = document.getElementById('image-file');
  let saved = null;

  // Remember the cursor position, because clicking the toolbar moves focus
  document.addEventListener('selectionchange', () => {
    const s = getSelection();
    if (s.rangeCount && editor.contains(s.anchorNode)) saved = s.getRangeAt(0).cloneRange();
  });

  function run(command, value) {
    editor.focus();
    if (saved) { const s = getSelection(); s.removeAllRanges(); s.addRange(saved); }
    document.execCommand(command, false, value);
  }

  for (const [id, command] of [['font-family', 'fontName'], ['font-size', 'fontSize']]) {
    document.getElementById(id).addEventListener('change', e => {
      if (e.target.value) run(command, e.target.value);
      e.target.value = '';
    });
  }
  document.getElementById('font-color').addEventListener('change', e => run('foreColor', e.target.value));

  document.getElementById('insert-link').addEventListener('click', () => {
    let url = (prompt('Link address:') || '').trim();
    if (!url) return;
    if (!/^(https?:|mailto:)/i.test(url)) url = 'https://' + url;
    if (saved && !saved.collapsed) return run('createLink', url);
    const a = document.createElement('a');
    a.href = url; a.textContent = url;
    run('insertHTML', a.outerHTML);
  });

  document.getElementById('insert-image').addEventListener('click', () => file.click());
  file.addEventListener('change', () => {
    const f = file.files[0];
    if (!f) return;
    const img = new Image();
    img.onload = () => {
      const scale = Math.min(1, 800 / img.width);
      const c = document.createElement('canvas');
      c.width = img.width * scale; c.height = img.height * scale;
      const g = c.getContext('2d');
      g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
      g.drawImage(img, 0, 0, c.width, c.height);
      run('insertImage', c.toDataURL('image/jpeg', 0.8));
      URL.revokeObjectURL(img.src);
      file.value = '';
    };
    img.src = URL.createObjectURL(f);
  });

  editor.addEventListener('click', e => {
    const a = e.target.closest('a');
    if (a && (e.ctrlKey || e.metaKey)) window.open(a.href, '_blank', 'noopener');
  });
})();