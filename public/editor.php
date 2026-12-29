<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$doc = null;

if ($id) {
    $q = $pdo->prepare(
        'SELECT id, title, content, version, updated_at
         FROM documents
         WHERE id = ? AND owner_id = ?'
    );

    $q->execute([$id, $_SESSION['user_id']]);
    $doc = $q->fetch();

    if (!$doc) {
        http_response_code(404);
        exit('Document not found.');
    }
}

// Generate CSRF token safely for JavaScript
$csrfJson = json_encode(
    csrf_token(),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

// Prepare document data
$documentJson = json_encode(
    $doc ?: null,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

// Avoid calling an undefined function.
// WebSocket authentication must be configured separately if required.
$wsToken = ($doc && function_exists('ws_token'))
    ? ws_token((int)$doc['id'])
    : null;

$wsTokenJson = json_encode(
    $wsToken,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$docIdJson = json_encode(
    $doc ? (int)$doc['id'] : null
);
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>PaperSync Editor</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="editor-page">

<header class="topbar">

    <a class="brand" href="dashboard.php">
        ← PaperSync
    </a>

    <input
        id="doc-title"
        class="title-input"
        value="<?= htmlspecialchars(
            $doc['title'] ?? 'Untitled document',
            ENT_QUOTES,
            'UTF-8'
        ) ?>"
        maxlength="200"
        aria-label="Document title"
    >

    <div class="status-area">

        <span id="save-status">Saved locally</span>

        <span id="online-status">●</span>

        <a href="logout.php">Log out</a>

    </div>

</header>
<div class="format-bar">
  <select id="font-family" aria-label="Font family">
    <option value="">Font</option>
    <option>Arial</option><option>Georgia</option><option>Times New Roman</option>
    <option>Verdana</option><option>Courier New</option>
    <option>Nirmala UI</option><option>Mangal</option>
  </select>
<select id="font-size" aria-label="Font size">
  <option value="">Size</option>
  <option value="5">5px</option><option value="8">8px</option><option value="10">10px</option>
  <option value="11">11px</option><option value="12">12px</option><option value="14">14px</option>
  <option value="16">16px</option><option value="18">18px</option><option value="24">24px</option>
  <option value="30">30px</option><option value="36">36px</option><option value="48">48px</option>
  <option value="60">60px</option><option value="72">72px</option>

</select>
<button type="button" data-cmd="bold" title="Bold"><b>B</b></button>
<button type="button" data-cmd="italic" title="Italic"><i>I</i></button>
<button type="button" data-cmd="underline" title="Underline"><u>U</u></button>
<button type="button" data-cmd="subscript" title="Subscript">X<sub>2</sub></button>
<button type="button" data-cmd="superscript" title="Superscript">X<sup>2</sup></button>
  <label class="color-pick">Colour <input type="color" id="font-color" value="#0f2547"></label>
  <button type="button" id="insert-image">Insert image</button>
  <input type="file" id="image-file" accept="image/png,image/jpeg,image/gif,image/webp" hidden>
  <button type="button" id="insert-link">Insert link</button>
     <button type="button" id="nepali-toggle" aria-pressed="false">नेपाली: Off</button>
     <button type="button" id="cite-button">Cite</button>
</div>
<dialog id="cite-dialog">
  <form method="dialog" id="cite-form">
    <h3>Add citation</h3>
    <label>Reuse a source <select id="cite-existing"><option value="">New source</option></select></label>
    <label>Authors <input name="authors" placeholder="Thapa, N.; Rai, S." required></label>
    <label>Year <input name="year" placeholder="2025" required></label>
    <label>Title <input name="title" required></label>
    <label>Journal or publisher <input name="source"></label>
    <label>URL <input name="url" type="url"></label>
    <div><button type="submit">Insert</button> <button type="button" id="cite-cancel">Cancel</button></div>
  </form>
</dialog>
<main class="editor-wrap">

    <div class="editor-tools">

        <button id="save-button" type="button">
            Save
        </button>

        <button id="sync-button" type="button">
            Sync now
        </button>

        <span id="collab-status" class="muted">
            Connecting…
        </span>

    </div>

    <div
        id="editor"
        class="editor"
        contenteditable="true"
        spellcheck="true"
        role="textbox"
        aria-multiline="true"
        data-placeholder="Start writing…"
    ><?= htmlspecialchars(
        $doc['content'] ?? '',
        ENT_QUOTES,
        'UTF-8'
    ) ?></div>

    <footer class="editor-footer">

        <span id="word-count">0 words</span>

        <span id="last-saved">
            Saved on this device first.
        </span>

    </footer>

</main>

<!-- JavaScript configuration -->
<script>
window.APP_CSRF = <?= $csrfJson ?>;
window.WS_TOKEN = <?= $wsTokenJson ?>;
window.DOC_ID = <?= $docIdJson ?>;
window.INITIAL_DOC = <?= $documentJson ?>;
</script>

<!-- Existing JavaScript files -->
<script src="assets/js/config.js"></script>
<script src="assets/js/storage.js"></script>
<script src="assets/js/editor.js"></script>
<script src="assets/js/toolbar.js"></script>
<script src="assets/js/nepali.js?v=2"></script>
<script src="assets/js/citations.js?v=1"></script>
</body>
</html>
