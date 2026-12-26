<?php

require_once __DIR__ . '/../../includes/bootstrap.php';

$uid = require_auth();
$method = $_SERVER['REQUEST_METHOD'];

// GET: Retrieve documents
if ($method === 'GET') {

    if (isset($_GET['id'])) {

        $q = $pdo->prepare(
            'SELECT id, title, content, version, updated_at
             FROM documents
             WHERE id = ? AND owner_id = ?'
        );

        $q->execute([(int)$_GET['id'], $uid]);

        $d = $q->fetch();

        if (!$d) {
            json_response(['error' => 'Not found'], 404);
        }

        json_response(['document' => $d]);
    }

    $q = $pdo->prepare(
        'SELECT id, title, version, updated_at
         FROM documents
         WHERE owner_id = ?
         ORDER BY updated_at DESC'
    );

    $q->execute([$uid]);

    json_response(['documents' => $q->fetchAll()]);
}


// POST: Create or update documents
if ($method === 'POST') {

    require_csrf();

    $d = request_json();

    $title = trim((string)($d['title'] ?? 'Untitled document'));
    $content = (string)($d['content'] ?? '');

    if ($title === '') {
        $title = 'Untitled document';
    }

    if (mb_strlen($title) > 200 || mb_strlen($content) > 2000000) {
        json_response(['error' => 'Document too large'], 422);
    }

    // Update existing document
    if (!empty($d['id'])) {

        $id = (int)$d['id'];

        $q = $pdo->prepare(
            'UPDATE documents
             SET title = ?, content = ?, version = version + 1
             WHERE id = ? AND owner_id = ?'
        );

        $q->execute([$title, $content, $id, $uid]);

        $q = $pdo->prepare(
            'SELECT id, version, updated_at
             FROM documents
             WHERE id = ? AND owner_id = ?'
        );

        $q->execute([$id, $uid]);

        $saved = $q->fetch();

        if (!$saved) {
            json_response(['error' => 'Document not found'], 404);
        }

        json_response(['document' => $saved, 'ws_token' => ws_token($id)]);
    }

    // Create new document
    $q = $pdo->prepare(
        'INSERT INTO documents (owner_id, title, content)
         VALUES (?, ?, ?)'
    );

    $q->execute([$uid, $title, $content]);

    $id = (int)$pdo->lastInsertId();

    $q = $pdo->prepare(
        'SELECT id, version, updated_at
         FROM documents
         WHERE id = ? AND owner_id = ?'
    );

    $q->execute([$id, $uid]);

    json_response(['document' => $q->fetch(), 'ws_token' => ws_token($id)], 201);


// DELETE: Delete a document
if ($method === 'DELETE') {

    require_csrf();

    $id = (int)($_GET['id'] ?? 0);

    if ($id <= 0) {
        json_response(['error' => 'Invalid document ID'], 400);
    }

    $q = $pdo->prepare(
        'DELETE FROM documents
         WHERE id = ? AND owner_id = ?'
    );

    $q->execute([$id, $uid]);

    if ($q->rowCount() === 0) {
        json_response(['error' => 'Document not found'], 404);
    }

    json_response([
        'success' => true,
        'message' => 'Document deleted successfully.'
    ]);
}


// Unsupported method
json_response(['error' => 'Method not allowed'], 405);
}