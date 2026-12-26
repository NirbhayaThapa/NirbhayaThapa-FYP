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

   document.getElementById('font-family').addEventListener('change', e => {
    if (e.target.value) run('fontName', e.target.value);
    e.target.value = '';
  });

  // The browser only supports sizes 1-7, so apply 7 and then swap in pixels
  document.getElementById('font-size').addEventListener('change', e => {
    const px = e.target.value;
    e.target.value = '';
    if (!px || !saved || saved.collapsed) return;
    const old = new Set(editor.querySelectorAll('font[size="7"]'));
    document.execCommand('styleWithCSS', false, false);
    run('fontSize', '7');
    editor.querySelectorAll('font[size="7"]').forEach(f => {
      if (old.has(f)) return;
      f.removeAttribute('size');
      f.style.fontSize = px + 'px';
      f.querySelectorAll('font').forEach(inner => {
        inner.removeAttribute('size');
        inner.style.fontSize = '';
      });
    });
  });

  document.querySelectorAll('.format-bar [data-cmd]').forEach(button => {
    button.addEventListener('mousedown', e => e.preventDefault());
    button.addEventListener('click', () => run(button.dataset.cmd));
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