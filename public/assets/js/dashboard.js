(() => {
    const list = document.getElementById('document-list');
    const banner = document.getElementById('offline-banner');
    const status = document.getElementById('sync-status');

    // Search and sorting elements.
    const searchInput = document.getElementById('document-search');
    const searchMessage = document.getElementById('search-message');
    const sortSelect = document.getElementById('document-sort');

    // Prevent multiple sync operations at the same time.
    let syncing = false;

    // Display online/offline connection status.
    function connection() {
        banner.textContent = navigator.onLine
            ? 'Online — changes can sync to the server.'
            : 'Offline — documents are saved on this device.';

        banner.className = 'notice ' +
            (navigator.onLine ? 'success' : 'warning');
    }

    // Search documents by title.
    function searchDocuments() {

        const searchText = searchInput.value
            .trim()
            .toLowerCase();

        const cards = list.querySelectorAll('.doc-card');

        let found = 0;

        cards.forEach(card => {

            const titleElement = card.querySelector('strong');

            const documentTitle = titleElement
                ? titleElement.textContent.trim().toLowerCase()
                : '';

            const matches = documentTitle.includes(searchText);

            // Display only matching documents.
            card.style.display = matches ? '' : 'none';

            if (matches) {
                found++;
            }
        });

        // Display message when no documents match.
        searchMessage.style.display =
            found === 0 ? 'block' : 'none';
    }

    // Sort documents alphabetically.
    function sortDocuments() {

        const cards = Array.from(
            list.querySelectorAll('.doc-card')
        );

        const order = sortSelect.value;

        cards.sort((a, b) => {

            const titleA = a.querySelector('strong')
                .textContent.trim();

            const titleB = b.querySelector('strong')
                .textContent.trim();

            const comparison = titleA.localeCompare(
                titleB,
                undefined,
                { sensitivity: 'base' }
            );

            return order === 'asc'
                ? comparison
                : -comparison;
        });

        // Rearrange document cards.
        cards.forEach(card => {
            list.appendChild(card);
        });

        // Apply search after sorting.
        searchDocuments();
    }

    // Create a new document.
    async function create() {

        const d = {
            localKey: 'new-' + Date.now(),
            id: null,
            title: 'Untitled document',
            content: '',
            dirty: true
        };

        await LocalDocs.put(d);

        location.href = 'editor.php?local=' +
            encodeURIComponent(d.localKey);
    }

    // Synchronise local documents with the server.
    async function sync() {

        if (syncing) return;

        if (!navigator.onLine) {
            status.textContent =
                'Offline — sync will resume when connected.';
            return;
        }

        syncing = true;
        status.textContent = 'Syncing…';

        try {

            const dirtyDocs = await LocalDocs.dirty();

            for (const d of dirtyDocs) {

                const current = await LocalDocs.get(d.localKey);

                if (!current || !current.dirty) {
                    continue;
                }

                const r = await fetch(
                    APP_CONFIG.API_BASE + '/documents.php',
                    {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': window.APP_CSRF
                        },
                        body: JSON.stringify({
                            id: current.id,
                            title: current.title,
                            content: current.content
                        })
                    }
                );

                if (!r.ok) {
                    throw Error('Sync failed (' + r.status + ')');
                }

                const x = await r.json();

                await LocalDocs.markSynced(
                    current.localKey,
                    x.document
                );
            }

            status.textContent = 'All changes synced.';

            await load();

        } catch (e) {

            status.textContent = e.message;

        } finally {

            syncing = false;
        }
    }

    // Delete a server document.
    async function deleteDocument(id, title, button) {

        if (!confirm(
            'Are you sure you want to delete "' +
            title + '"?\n\nThis action cannot be undone.'
        )) {
            return;
        }

        if (!navigator.onLine) {
            alert('You must be online to delete a server document.');
            return;
        }

        button.disabled = true;
        button.textContent = 'Deleting...';

        try {

            const r = await fetch(
                APP_CONFIG.API_BASE +
                '/documents.php?id=' +
                encodeURIComponent(id),
                {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-Token': window.APP_CSRF
                    }
                }
            );

            const result = await r.json();

            if (!r.ok) {
                throw Error(
                    result.error || 'Could not delete document.'
                );
            }

            status.textContent = 'Document deleted successfully.';

            // Refresh dashboard.
            await load();

        } catch (e) {

            alert(e.message);

            button.disabled = false;
            button.textContent = 'Delete';
        }
    }

    // Load documents from server and local storage.
    async function load() {

        if (!navigator.onLine) {

            // Sort and search offline-visible documents.
            sortDocuments();

            return;
        }

        try {

            const r = await fetch(
                APP_CONFIG.API_BASE + '/documents.php'
            );

            if (!r.ok) return;

            const x = await r.json();

            const serverDocs = x.documents || [];
            const localDocs = await LocalDocs.all();

            const serverIds = new Set(
                serverDocs.map(d => String(d.id))
            );

            const docs = [
                ...serverDocs.map(d => ({
                    ...d,
                    serverDocument: true,
                    href: 'editor.php?id=' + d.id
                })),

                ...localDocs
                    .filter(d =>
                        d.dirty &&
                        (!d.id || !serverIds.has(String(d.id)))
                    )
                    .map(d => ({
                        ...d,
                        serverDocument: false,
                        href: 'editor.php?local=' +
                            encodeURIComponent(d.localKey)
                    }))
            ];

            // Clear existing document cards.
            list.replaceChildren();

            docs.forEach(d => {

                // Create document card.
                const card = document.createElement('div');
                card.className = 'doc-card';

                // Document opening link.
                const a = document.createElement('a');

                a.href = d.href;
                a.className = 'doc-card-link';

                const b = document.createElement('strong');

                b.textContent = d.title || 'Untitled document';

                const s = document.createElement('small');

                s.textContent =
                    d.updated_at || 'Saved on this device';

                a.append(b, s);

                card.append(a);

                // Add Delete button to server documents only.
                if (d.serverDocument && Number(d.is_owner)) {

                    const deleteButton =
                        document.createElement('button');

                    deleteButton.type = 'button';
                    deleteButton.className = 'delete-document';
                    deleteButton.textContent = 'Delete';

                    deleteButton.addEventListener('click', () => {

                        deleteDocument(
                            d.id,
                            d.title || 'Untitled document',
                            deleteButton
                        );

                    });

                    card.append(deleteButton);
                }

                list.append(card);
            });

            // Apply sorting and searching after loading.
            sortDocuments();

        } catch (e) {

            console.error('Could not load documents:', e);
        }
    }

    // Button events.
    document.getElementById('new-document')
        .addEventListener('click', create);

    document.getElementById('sync-now')
        .addEventListener('click', sync);

    // Search event.
    searchInput.addEventListener('input', searchDocuments);

    // Sorting event.
    sortSelect.addEventListener('change', sortDocuments);

    // Connection events.
    addEventListener('online', () => {
        connection();
        sync();
    });

    addEventListener('offline', () => {
        connection();
        sortDocuments();
    });

    // Initial setup.
    connection();
    load();
    sync();

    // Register service worker.
    if ('serviceWorker' in navigator) {

        navigator.serviceWorker
            .register('sw.js')
            .catch(console.error);
    }

})();
