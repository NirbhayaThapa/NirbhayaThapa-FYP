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
function ws_token(int $docId): string {
 $secret=trim((string)file_get_contents(__DIR__.'/../config/ws_secret.txt'));
 if (strlen($secret)<32) throw new RuntimeException('WebSocket secret missing');
 $data=$docId.'.'.(time()+3600);
 return $data.'.'.hash_hmac('sha256',$data,$secret);
}