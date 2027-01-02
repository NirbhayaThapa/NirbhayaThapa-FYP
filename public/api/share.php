<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$uid = require_auth();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['error' => 'Method not allowed'], 405);
require_csrf();

$d = request_json();
$id = (int)($d['id'] ?? 0);
if (!in_array(doc_role($pdo, $id, $uid), ['owner', 'admin'], true)) {
    json_response(['error' => 'Only the owner or an admin can share'], 403);
}
$action = $d['action'] ?? 'list';
$role = (string)($d['role'] ?? '');
$email = strtolower(trim((string)($d['email'] ?? '')));

if ($action === 'add') {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['viewer', 'editor', 'admin'], true)) {
        json_response(['error' => 'Enter a valid email and role'], 422);
    }
    $pdo->prepare('INSERT INTO document_access (document_id, email, role) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE role = VALUES(role)')
        ->execute([$id, $email, $role]);
} elseif ($action === 'remove') {
    $pdo->prepare('DELETE FROM document_access WHERE document_id = ? AND email = ?')->execute([$id, $email]);
} elseif ($action === 'link') {
    if (!in_array($role, ['viewer', 'editor'], true)) json_response(['error' => 'Links can be viewer or editor only'], 422);
    $token = bin2hex(random_bytes(16));
    $pdo->prepare('INSERT INTO document_links (token, document_id, role) VALUES (?, ?, ?)')->execute([$token, $id, $role]);
    json_response(['link' => 'join.php?t=' . $token]);
} elseif ($action === 'reset') {
    $pdo->prepare('DELETE FROM document_links WHERE document_id = ?')->execute([$id]);
}

$q = $pdo->prepare('SELECT email, role FROM document_access WHERE document_id = ? ORDER BY email');
$q->execute([$id]);
json_response(['people' => $q->fetchAll()]);