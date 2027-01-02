<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$token = (string)($_GET['t'] ?? '');
$q = $pdo->prepare('SELECT document_id, role FROM document_links WHERE token = ?');
$q->execute([$token]);
$link = $q->fetch();
if (!$link) { http_response_code(404); exit('This link is invalid or was reset.'); }

if (empty($_SESSION['user_id'])) {
    $_SESSION['join'] = 'join.php?t=' . urlencode($token);
    header('Location: login.php');
    exit;
}
unset($_SESSION['join']);
$uid = (int)$_SESSION['user_id'];
if (!doc_role($pdo, (int)$link['document_id'], $uid)) {
    $pdo->prepare('INSERT INTO document_access (document_id, email, role) SELECT ?, email, ? FROM users WHERE id = ?')
        ->execute([$link['document_id'], $link['role'], $uid]);
}
header('Location: editor.php?id=' . (int)$link['document_id']);