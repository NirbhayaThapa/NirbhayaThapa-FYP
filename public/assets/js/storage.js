
// IndexedDB local-first document cache.
(() => {
    const DB = 'papersync-local';
    const STORE = 'docs';

    function open() {
        return new Promise((ok, no) => {
            const r = indexedDB.open(DB, 1);

            r.onupgradeneeded = () => {
                if (!r.result.objectStoreNames.contains(STORE)) {
                    r.result.createObjectStore(STORE, {
                        keyPath: 'localKey'
                    });
                }
            };

            r.onsuccess = () => ok(r.result);
            r.onerror = () => no(r.error);
        });
    }

    async function put(d) {
        const db = await open();

        return new Promise((ok, no) => {
            const tx = db.transaction(STORE, 'readwrite');

            tx.objectStore(STORE).put({
                ...d,
                localKey: String(d.localKey || d.id || 'new'),
                dirty: d.dirty !== false,
                savedAt: Date.now()
            });

            tx.oncomplete = () => ok();
            tx.onerror = () => no(tx.error);
        });
    }

    async function get(k) {
        const db = await open();

        return new Promise((ok, no) => {
            const r = db.transaction(STORE)
                .objectStore(STORE)
                .get(String(k));

            r.onsuccess = () => ok(r.result || null);
            r.onerror = () => no(r.error);
        });
    }

    async function all() {
        const db = await open();

        return new Promise((ok, no) => {
            const r = db.transaction(STORE)
                .objectStore(STORE)
                .getAll();

            r.onsuccess = () => ok(r.result || []);
            r.onerror = () => no(r.error);
        });
    }

    async function dirty() {
        return (await all()).filter(d => d.dirty);
    }

    // Move a local document to its server ID after successful sync.
    // Delete the old local key and save the synced record atomically.
    async function markSynced(k, s) {
        const db = await open();

        return new Promise((ok, no) => {
            const tx = db.transaction(STORE, 'readwrite');
            const st = tx.objectStore(STORE);
            const oldKey = String(k);
            const newKey = String(s.id);

            const r = st.get(oldKey);

            r.onsuccess = () => {
                if (!r.result) return;

                const updated = {
                    ...r.result,
                    id: Number(s.id),
                    localKey: newKey,
                    dirty: false,
                    version: s.version,
                    updated_at: s.updated_at || r.result.updated_at
                };

                if (oldKey !== newKey) {
                    st.delete(oldKey);
                }

                st.put(updated);
            };

            r.onerror = () => no(r.error);
            tx.oncomplete = () => ok();
            tx.onerror = () => no(tx.error);
            tx.onabort = () => no(tx.error);
        });
    }

    window.LocalDocs = {
        put,
        get,
        all,
        dirty,
        markSynced
    };
})();
