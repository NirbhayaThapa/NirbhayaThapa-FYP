<?php
require_once __DIR__.'/../includes/bootstrap.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$q = $pdo->prepare(
    'SELECT id, title, updated_at
     FROM documents
     WHERE owner_id=?
     ORDER BY updated_at DESC'
);

$q->execute([$_SESSION['user_id']]);
$docs = $q->fetchAll();

$csrf = htmlspecialchars(csrf_token(), ENT_QUOTES);
$userName = htmlspecialchars(
    $_SESSION['user_name'] ?? 'User',
    ENT_QUOTES,
    'UTF-8'
);
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Your Workspace - PaperSync</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<header class="topbar">

    <a class="brand" href="dashboard.php">
        <span class="brand-mark">P</span> PaperSync
    </a>

    <div class="topbar-right">
        <span class="signed-in">
            Signed in as <strong><?=$userName?></strong>
        </span>

        <a href="logout.php">Log out</a>
    </div>

</header>

<main class="container dashboard-container">

    <section class="welcome-panel">

        <div>
            <span class="eyebrow">YOUR WORKSPACE</span>

            <h1>Welcome back, <?=$userName?>.</h1>

            <p class="muted">
                Pick up where you left off, or start something new.
            </p>
        </div>

        <button
            id="new-document"
            class="primary new-doc-button"
            type="button">
            + New document
        </button>

    </section>

    <div class="workspace-stats">

        <div class="stat-card">
            <span class="stat-icon">▤</span>
            <div>
                <strong><?=count($docs)?></strong>
                <small>Saved documents</small>
            </div>
        </div>

        <div class="stat-card">
            <span class="stat-icon">☁</span>
            <div>
                <strong id="connection-label">Checking...</strong>
                <small>Connection status</small>
            </div>
        </div>

        <div class="stat-card">
            <span class="stat-icon">↻</span>
            <div>
                <strong>Auto</strong>
                <small>Local-first saving</small>
            </div>
        </div>

    </div>

    <div id="offline-banner" class="notice">
        Checking connection...
    </div>

    <div class="toolbar">
        <button id="sync-now" type="button">
            Sync now
        </button>

        <span id="sync-status" class="muted">
            Checking changes...
        </span>
    </div>

    <section class="documents-section">

        <div class="documents-heading">

            <div>
                <h2>Your documents</h2>
                <p class="muted">
                    Your writing, all in one place.
                </p>
            </div>

        </div>

        <div class="document-toolbar">

            <div class="document-search-container">
                <input
                    type="search"
                    id="document-search"
                    placeholder="Search your documents..."
                    autocomplete="off"
                    aria-label="Search documents">
            </div>

            <div class="document-sort-container">

                <label for="document-sort">Sort by:</label>

                <select id="document-sort">
                    <option value="asc">A to Z</option>
                    <option value="desc">Z to A</option>
                </select>

            </div>

        </div>

        <p
            id="search-message"
            class="muted search-message"
            role="status"
            hidden>
            No documents found.
        </p>

        <div id="document-list" class="doc-list">

            <?php foreach ($docs as $d): ?>

                <div class="doc-card">

                    <a
                        class="doc-card-link"
                        href="editor.php?id=<?=(int)$d['id']?>">

                        <span class="doc-icon">▤</span>

                        <strong>
                            <?=htmlspecialchars(
                                $d['title'],
                                ENT_QUOTES,
                                'UTF-8'
                            )?>
                        </strong>

                        <small>
                            <?=htmlspecialchars(
                                $d['updated_at'],
                                ENT_QUOTES,
                                'UTF-8'
                            )?>
                        </small>

                    </a>

                    <button
                        type="button"
                        class="delete-document"
                        onclick="return false;"
                        disabled>
                        Delete
                    </button>

                </div>

            <?php endforeach; ?>

        </div>

        <p class="muted small">
            Offline documents appear here after sync.
        </p>

    </section>

</main>

<script>
    window.APP_CSRF = "<?=$csrf?>";
</script>

<script src="assets/js/config.js"></script>
<script src="assets/js/storage.js"></script>
<script src="assets/js/dashboard.js"></script>

</body>
</html>