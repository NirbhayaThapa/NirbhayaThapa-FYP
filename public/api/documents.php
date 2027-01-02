<?php
require_once __DIR__ . '/../../includes/bootstrap.php';

$uid = require_auth();
$method = $_SERVER['REQUEST_METHOD'];
$access = '(owner_id = ? OR id IN (SELECT a.document_id FROM document_access a JOIN users u ON u.email = a.email WHERE u.id = ?))';

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $q = $pdo->prepare("SELECT id, title, content, version, updated_at FROM documents WHERE id = ? AND $access");
        $q->execute([(int)$_GET['id'], $uid, $uid]);
        $d = $q->fetch();
        if (!$d) json_response(['error' => 'Not found'], 404);
        json_response(['document' => $d]);
    }
    $q = $pdo->prepare("SELECT id, title, version, updated_at, (owner_id = ?) AS is_owner FROM documents WHERE $access ORDER BY updated_at DESC");
    $q->execute([$uid, $uid, $uid]);
    json_response(['documents' => $q->fetchAll()]);
}

if ($method === 'POST') {
    require_csrf();
    $d = request_json();
    $title = trim((string)($d['title'] ?? '')) ?: 'Untitled document';
    $content = (string)($d['content'] ?? '');
    if (mb_strlen($title) > 200 || mb_strlen($content) > 2000000) {
        json_response(['error' => 'Document too large'], 422);
    }

    $status = 200;
    if (!empty($d['id'])) {
        $id = (int)$d['id'];
        $role = doc_role($pdo, $id, $uid);
        if (!$role) json_response(['error' => 'Document not found'], 404);
        if ($role === 'viewer') json_response(['error' => 'You have view-only access'], 403);

        $q = $pdo->prepare('UPDATE documents SET title = ?, content = ?, version = version + 1 WHERE id = ?');
        $q->execute([$title, $content, $id]);
    } else {
        $q = $pdo->prepare('INSERT INTO documents (owner_id, title, content) VALUES (?, ?, ?)');
        $q->execute([$uid, $title, $content]);
        $id = (int)$pdo->lastInsertId();
        $role = 'owner';
        $status = 201;
    }

    $q = $pdo->prepare('SELECT id, version, updated_at FROM documents WHERE id = ?');
    $q->execute([$id]);
    json_response(['document' => $q->fetch(), 'ws_token' => ws_token($id, $role)], $status);
}

if ($method === 'DELETE') {
    require_csrf();
    $q = $pdo->prepare('DELETE FROM documents WHERE id = ? AND owner_id = ?');
    $q->execute([(int)($_GET['id'] ?? 0), $uid]);
    if ($q->rowCount() === 0) json_response(['error' => 'Document not found'], 404);
    json_response(['success' => true]);
}

json_response(['error' => 'Method not allowed'], 405);