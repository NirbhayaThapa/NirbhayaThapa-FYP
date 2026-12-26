(()=>{const editor=document.getElementById('editor'),title=document.getElementById('doc-title'),status=document.getElementById('save-status'),words=document.getElementById('word-count'),collab=document.getElementById('collab-status'),online=document.getElementById('online-status');let id=window.DOC_ID,localKey=new URLSearchParams(location.search).get('local')||String(id||('new-'+Date.now())),ws=null,timer=null,remote=false;
    function clean(html){
  const doc=new DOMParser().parseFromString(String(html||''),'text/html');
  const ok=['B','I','U','S','STRONG','EM','BR','DIV','P','SPAN','UL','OL','LI','H1','H2','H3','BLOCKQUOTE'];
  doc.body.querySelectorAll('*').forEach(el=>{
    if(['SCRIPT','STYLE'].includes(el.tagName)) el.remove();
    else if(!ok.includes(el.tagName)) el.replaceWith(el.textContent);
    else [...el.attributes].forEach(a=>el.removeAttribute(a.name));
  });
  return doc.body.innerHTML;
}
function count(){const t=editor.innerText.trim();words.textContent=(t?t.split(/\\s+/).length:0)+' words';}
async function saveLocal(){if(remote)return;const d={id,localKey,title:title.value.trim()||'Untitled document',content:editor.innerHTML,dirty:true};await LocalDocs.put(d);status.textContent='Saved on this device';document.getElementById('last-saved').textContent='Saved '+new Date().toLocaleTimeString();if(id&&ws&&ws.readyState===1)ws.send(JSON.stringify({type:'update',title:d.title,content:d.content}));}
async function sync() {
    if (!navigator.onLine) {
        status.textContent = 'Offline — saved locally';
        return;
    }

    status.textContent = 'Syncing…';

    try {
        const old = await LocalDocs.get(localKey);
        const csrfToken = window.APP_CSRF;

        if (!csrfToken) {
            throw new Error(
                'CSRF token missing. Please refresh the page.'
            );
        }

        const apiUrl = new URL(
            APP_CONFIG.API_BASE.replace(/\/$/, '') + '/documents.php',
            window.location.href
        );

        // API must use the same origin as the editor.
        if (apiUrl.origin !== window.location.origin) {
            throw new Error(
                'API and editor must use the same website origin.'
            );
        }

        const response = await fetch(apiUrl, {
            method: 'POST',

            credentials: 'same-origin',

            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },

            body: JSON.stringify({
                id: id,
                title: title.value.trim() || 'Untitled document',
                content: editor.innerHTML
            })
        });

        const result = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(
                result.error ||
                result.details ||
                'Server save failed (' + response.status + ')'
            );
        }

        id = Number(result.document.id);

        await LocalDocs.markSynced(
            old?.localKey || localKey,
            result.document
        ).catch(() => {});

        localKey = String(id);

        history.replaceState(
            {},
            '',
            'editor.php?id=' + id
        );

        status.textContent = 'Synced to server';

        if (!ws || ws.readyState > 1) {
            connect();
        }

    } catch (error) {
        console.error('Document synchronization error:', error);

        status.textContent = 'Saved locally; ' + error.message;
    }
}
function connect(){if(!id||!navigator.onLine){collab.textContent='Live updates available after online save.';return;}try{ws=new WebSocket(APP_CONFIG.REALTIME_WS_URL+'/ws/'+id);ws.onopen=()=>collab.textContent='Live connection active';ws.onclose=()=>collab.textContent='Live connection disconnected';ws.onerror=()=>collab.textContent='Live service unavailable';ws.onmessage=e=>{let m;try{m=JSON.parse(e.data);}catch(_){return;}if(m.type!=='update')return;remote=true;if(document.activeElement!==title)title.value=m.title;if(document.activeElement!==editor)editor.innerHTML=m.content;remote=false;count();status.textContent='Updated by another collaborator';};}catch(_){collab.textContent='Live service unavailable';}}
editor.addEventListener('input',()=>{count();clearTimeout(timer);timer=setTimeout(saveLocal,300);});title.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(saveLocal,300);});
document.getElementById('save-button').addEventListener('click',async()=>{await saveLocal();await sync();});document.getElementById('sync-button').addEventListener('click',sync);
addEventListener('online',()=>{online.style.color='green';sync();});addEventListener('offline',()=>{online.style.color='orange';status.textContent='Offline — saved locally';});
(async()=>{if(window.INITIAL_DOC){const d=window.INITIAL_DOC;title.value=d.title;editor.innerHTML=d.content;id=Number(d.id);localKey=String(id);await LocalDocs.put({id,localKey,title:d.title,content:d.content,dirty:false});connect();}else{const d=await LocalDocs.get(localKey);if(d){title.value=d.title;editor.innerHTML=d.content;}if(navigator.onLine)await sync();}count();if('serviceWorker'in navigator)navigator.serviceWorker.register('sw.js').catch(()=>{});})();
})();
