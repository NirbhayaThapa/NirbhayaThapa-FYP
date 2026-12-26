
<?php

require_once __DIR__ . '/../../includes/bootstrap.php';

set_exception_handler(function (Throwable $e) {
    error_log($e->__toString());

    json_response([
        'error' => 'Server error while saving the document.',
        'details' => $e->getMessage()
    ], 500);
});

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
        $document = $q->fetch();

        if (!$document) {
            json_response(['error' => 'Document not found'], 404);
        }

        json_response(['document' => $document]);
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

    $title = trim((string)($d['title'] ?? ''));
    $content = (string)($d['content'] ?? '');

    if ($title === '') {
        $title = 'Untitled document';
    }

    $titleLength = function_exists('mb_strlen')
        ? mb_strlen($title) : strlen($title);

    $contentLength = function_exists('mb_strlen')
        ? mb_strlen($content) : strlen($content);

    if ($titleLength > 200 || $contentLength > 2000000) {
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

        $status = 200;

    } else {

        // Create new document
        $q = $pdo->prepare(
            'INSERT INTO documents (owner_id, title, content)
             VALUES (?, ?, ?)'
        );

        $q->execute([$uid, $title, $content]);

        $id = (int)$pdo->lastInsertId();

        $status = 201;
    }

    // Retrieve saved document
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

    // ws_token() removed because it is not defined
    // in the current helpers.php file.

    json_response([
        'document' => $saved
    ], $status);
}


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
