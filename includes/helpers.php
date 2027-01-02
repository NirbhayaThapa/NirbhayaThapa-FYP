<?php
declare(strict_types=1);
function json_response(array $data,int $status=200): never {
 http_response_code($status); header('Content-Type: application/json; charset=utf-8');
 echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit;
}
function require_auth(): int {
 if (empty($_SESSION['user_id'])) json_response(['error'=>'Unauthenticated'],401);
 return (int)$_SESSION['user_id'];
}
function request_json(): array {
 $v=json_decode(file_get_contents('php://input')?:'{}',true); return is_array($v)?$v:[];
}
function csrf_token(): string {
 if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
 return $_SESSION['csrf_token'];
}
function require_csrf(): void {

    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';

    if (
        !is_string($provided) ||
        !is_string($expected) ||
        $provided === '' ||
        $expected === '' ||
        !hash_equals($expected, $provided)
    ) {
        json_response([
            'error' => 'Invalid CSRF token',
            'debug' => [
                'header_received' => $provided !== '',
                'session_token_exists' => $expected !== ''
            ]
        ], 419);
    }
}
function doc_role(PDO $pdo, int $docId, int $uid): ?string {
 $q=$pdo->prepare("SELECT CASE WHEN d.owner_id=u.id THEN 'owner' ELSE a.role END AS role FROM documents d JOIN users u ON u.id=? LEFT JOIN document_access a ON a.document_id=d.id AND a.email=u.email WHERE d.id=?");
 $q->execute([$uid,$docId]);
 $row=$q->fetch();
 return $row['role'] ?? null;
}
function ws_token(int $docId, string $role): string {
 $secret=trim((string)file_get_contents(__DIR__.'/../config/ws_secret.txt'));
 if (strlen($secret)<32) throw new RuntimeException('WebSocket secret missing');
 $data=$docId.'.'.$role.'.'.(time()+3600);
 return $data.'.'.hash_hmac('sha256',$data,$secret);
}
function link_signature(int $docId): string {
 $secret=trim((string)file_get_contents(__DIR__.'/../config/ws_secret.txt'));
 if (strlen($secret)<32) throw new RuntimeException('Secret missing');
 return hash_hmac('sha256','link.'.$docId,$secret);
}