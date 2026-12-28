(() => {
  const editor = document.getElementById('editor');
  const button = document.getElementById('nepali-toggle');
  let on = false;

  const pairs = s => Object.fromEntries(s.split(' ').map(p => p.split(':')));
  const consonants = pairs('k:क kh:ख g:ग gh:घ ng:ङ c:च ch:च chh:छ j:ज jh:झ yn:ञ T:ट Th:ठ D:ड Dh:ढ N:ण t:त th:थ d:द dh:ध n:न p:प ph:फ f:फ b:ब bh:भ m:म y:य r:र l:ल w:व v:व sh:श Sh:ष s:स h:ह z:ज q:क x:क्स gy:ज्ञ');
  const vowels = {
    a:['अ',''], aa:['आ','ा'], A:['आ','ा'], i:['इ','ि'], ee:['ई','ी'], I:['ई','ी'],
    u:['उ','ु'], oo:['ऊ','ू'], U:['ऊ','ू'], R:['ऋ','ृ'], e:['ए','े'], ai:['ऐ','ै'],
    o:['ओ','ो'], au:['औ','ौ']
  };
  const marks = { M:'ं', '~':'ँ', H:'ः', '\\':'्' };
  const common = pairs('nepali:नेपाली nepal:नेपाल kathmandu:काठमाडौं mero:मेरो naam:नाम tapai:तपाईं hami:हामी ramro:राम्रो bhasa:भाषा dhanyabad:धन्यवाद pani:पनि paani:पानी vidyarthi:विद्यार्थी');

  function find(word, i) {
    for (let len = 3; len > 0; len--) {
      let key = word.substr(i, len);
      if (!'TDNSAIURMH'.includes(key[0])) key = key[0].toLowerCase() + key.slice(1);
      if (Object.hasOwn(consonants, key) || Object.hasOwn(vowels, key) || Object.hasOwn(marks, key)) return [key, len];
    }
    return [word[i].toLowerCase(), 1];
  }

  function convert(word) {
    if (Object.hasOwn(common, word.toLowerCase())) return common[word.toLowerCase()];
    let out = '', afterConsonant = false;
    for (let i = 0; i < word.length;) {
      const [key, len] = find(word, i);
      if (Object.hasOwn(consonants, key)) {
        out += (afterConsonant ? '्' : '') + consonants[key];
        afterConsonant = true;
      } else {
        if (Object.hasOwn(vowels, key)) out += vowels[key][afterConsonant ? 1 : 0];
        else out += marks[key] ?? key;
        afterConsonant = false;
      }
      i += len;
    }
    return out;
  }

  function convertLastWord() {
    const s = getSelection();
    if (!s.rangeCount || !s.isCollapsed) return;
    const node = s.anchorNode, end = s.anchorOffset;
    if (node.nodeType !== Node.TEXT_NODE) return;
    const match = node.textContent.slice(0, end).match(/[A-Za-z~\\]+$/);
    if (!match) return;
    const range = document.createRange();
    range.setStart(node, end - match[0].length);
    range.setEnd(node, end);
    s.removeAllRanges();
    s.addRange(range);
    document.execCommand('insertText', false, convert(match[0]));
  }

  editor.addEventListener('keydown', e => {
    if (!on || e.ctrlKey || e.metaKey || e.altKey) return;
    if ([' ', 'Enter', 'Tab', ',', '?', '!', ';', ':', ')'].includes(e.key)) {
      convertLastWord();
    } else if (e.key === '.') {
      e.preventDefault();
      convertLastWord();
      document.execCommand('insertText', false, '।');
    } else if (/^[0-9]$/.test(e.key)) {
      e.preventDefault();
      convertLastWord();
      document.execCommand('insertText', false, '०१२३४५६७८९'[e.key]);
    }
  });

  button.addEventListener('mousedown', e => e.preventDefault());
  button.addEventListener('click', () => {
    on = !on;
    button.textContent = 'नेपाली: ' + (on ? 'On' : 'Off');
    button.setAttribute('aria-pressed', on);
    editor.focus();
  });
})();