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
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Documents</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<header class="topbar">
    <a class="brand" href="dashboard.php">PaperSync</a>

    <span>
        Signed in as <?=htmlspecialchars($_SESSION['user_name'] ?? 'User')?>
    </span>

    <a href="logout.php">Log out</a>
</header>

<main class="container">

    <div class="heading-row">
        <div>
            <h1>Your documents</h1>
            <p class="muted">Write, edit and sync across devices.</p>
        </div>

        <button id="new-document" class="primary">
            ＋ New document
        </button>
    </div>

    <div id="offline-banner" class="notice">
        Checking connection…
    </div>

    <div class="toolbar">
        <button id="sync-now">Sync now</button>
        <span id="sync-status" class="muted">
            Checking changes…
        </span>
    </div>

    <!-- Document Search -->
  <!-- Document Search -->


<div class="document-toolbar">

    <!-- Document Search -->
    <div class="document-search-container">
        <input
            type="search"
            id="document-search"
            placeholder="Search your documents..."
            autocomplete="off"
            aria-label="Search documents"
        >
    </div>

    <!-- Document Sorting -->
    <div class="document-sort-container">
        <label for="document-sort">Sort by:</label>

        <select id="document-sort">
            <option value="asc">A to Z</option>
            <option value="desc">Z to A</option>
        </select>
    </div>

</div>

    <!-- No search results message -->
    <p
        id="search-message"
        class="muted search-message"
        role="status"
        hidden
    >
        No documents found.
    </p>

    <!-- Document List -->
    <div id="document-list" class="doc-list">

        <?php foreach ($docs as $d): ?>

            <div class="doc-card">

                <a class="doc-card-link"
                   href="editor.php?id=<?=(int)$d['id']?>">

                    <strong>
                        <?=htmlspecialchars($d['title'])?>
                    </strong>

                    <small>
                        <?=htmlspecialchars($d['updated_at'])?>
                    </small>

                </a>

                <button
                    type="button"
                    class="delete-document"
                    onclick="return false;"
                    disabled
                    title="Delete becomes available when JavaScript loads">
                    Delete
                </button>

            </div>

        <?php endforeach; ?>

    </div>

    <p class="muted small">
        Offline documents appear here after sync.
    </p>

</main>

<script>
    window.APP_CSRF = "<?=$csrf?>";
</script>

<script src="assets/js/config.js"></script>
<script src="assets/js/storage.js"></script>
<script src="assets/js/dashboard.js"></script>

</body>
</html>
