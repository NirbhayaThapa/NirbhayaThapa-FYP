<?php
require_once __DIR__.'/../includes/bootstrap.php';
if(empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT); $doc=null;
if($id) { $q=$pdo->prepare('SELECT id,title,content,version,updated_at FROM documents WHERE id=? AND owner_id=?'); $q->execute([$id,$_SESSION['user_id']]); $doc=$q->fetch(); if(!$doc){http_response_code(404);exit('Document not found.');} }
$csrf=htmlspecialchars(csrf_token(),ENT_QUOTES);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Editor</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="editor-page"><header class="topbar"><a class="brand" href="dashboard.php">← PaperSync</a><input id="doc-title" class="title-input" value="<?=htmlspecialchars($doc['title']??'Untitled document',ENT_QUOTES)?>" maxlength="200" aria-label="Document title"><div class="status-area"><span id="save-status">Saved locally</span><span id="online-status">●</span><a href="logout.php">Log out</a></div></header>
<main class="editor-wrap"><div class="editor-tools"><button id="save-button">Save</button><button id="sync-button">Sync now</button><span id="collab-status" class="muted">Connecting…</span></div>
<div id="editor" class="editor" contenteditable="true" spellcheck="true" role="textbox" aria-multiline="true" data-placeholder="Start writing…"><?=htmlspecialchars($doc['content']??'')?></div>
<footer class="editor-footer"><span id="word-count">0 words</span><span id="last-saved">Saved on this device first.</span></footer></main>
<script>window.APP_CSRF="<?=$csrf?>"<script>window.APP_CSRF="<?=$csrf?>";window.WS_TOKEN=<?=json_encode($doc?ws_token((int)$doc['id']):null)?>;window.DOC_ID=<?=$doc?(int)$doc['id']:'null'?>;window.INITIAL_DOC=<?=json_encode($doc?:null,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;</script>;window.DOC_ID=<?=$doc?(int)$doc['id']:'null'?>;window.INITIAL_DOC=<?=json_encode($doc?:null,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;</script>
<script src="assets/js/config.js"></script><script src="assets/js/storage.js"></script><script src="assets/js/editor.js"></script></body></html>
