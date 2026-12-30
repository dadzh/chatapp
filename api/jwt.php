<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

const ACCESS_TOKEN_SECONDS  = 1 * 60;
const REFRESH_TOKEN_SECONDS = 7 * 24 * 3600;

function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string
{
    return (string) base64_decode(strtr($data, '-_', '+/'));
}

function jwt_secret(): string
{
    $secret = $_ENV['JWT_SECRET'] ?? '';
    if (strlen($secret) < 32) {
        throw new Exception('JWT_SECRET in .env must be at least 32 characters');
    }
    return $secret;
}

function create_jwt(array $payload): string
{
    $header = base64url_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $body = base64url_encode(json_encode($payload));
    $signature = base64url_encode(hash_hmac('sha256', $header . '.' . $body, jwt_secret(), true));

    return $header . '.' . $body . '.' . $signature;
}

function verify_jwt(string $jwt): ?array
{
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) {
        return null;
    }
    [$header, $body, $signature] = $parts;

    $expected = base64url_encode(hash_hmac('sha256', $header . '.' . $body, jwt_secret(), true));
    if (!hash_equals($expected, $signature)) {
        return null;
    }

    $payload = json_decode(base64url_decode($body), true);
    if (!is_array($payload) || !isset($payload['exp']) || time() >= $payload['exp']) {
        return null;
    }
    return $payload;
}

function set_auth_cookie(string $name, string $value, int $expires): void
{
    setcookie($name, $value, [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function issue_tokens(int $userId): void
{
    $now = time();
    $access = create_jwt([
        'sub'  => $userId,
        'type' => 'access',
        'iat'  => $now,
        'exp'  => $now + ACCESS_TOKEN_SECONDS,
    ]);

    $refresh = bin2hex(random_bytes(32));
    DB::queryExecuter(
        'INSERT INTO refresh_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
        [$userId, hash('sha256', $refresh), date('Y-m-d H:i:s', $now + REFRESH_TOKEN_SECONDS)],
        'check'
    );

    DB::queryExecuter('DELETE FROM refresh_tokens WHERE expires_at < ?', [date('Y-m-d H:i:s', $now)], 'check');

    set_auth_cookie('access_token', $access, $now + ACCESS_TOKEN_SECONDS);
    set_auth_cookie('refresh_token', $refresh, $now + REFRESH_TOKEN_SECONDS);
}

function current_user_id(): ?int
{
    $payload = verify_jwt($_COOKIE['access_token'] ?? '');
    if ($payload !== null && ($payload['type'] ?? '') === 'access') {
        return (int) $payload['sub'];
    }
    return refresh_login();
}

function refresh_login(): ?int
{
    $refresh = $_COOKIE['refresh_token'] ?? '';
    if ($refresh === '') {
        return null;
    }

    $row = DB::queryExecuter(
        'SELECT t.id, t.user_id, t.expires_at, u.is_active
         FROM refresh_tokens t
         JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = ?',
        [hash('sha256', $refresh)],
        'fetch'
    );
    if (!$row) {
        return null;
    }

    DB::queryExecuter('DELETE FROM refresh_tokens WHERE id = ?', [$row['id']], 'check');

    if (!$row['is_active'] || strtotime($row['expires_at']) < time()) {
        return null;
    }

    issue_tokens((int) $row['user_id']);
    return (int) $row['user_id'];
}

function revoke_tokens(): void
{
    $refresh = $_COOKIE['refresh_token'] ?? '';
    if ($refresh !== '') {
        DB::queryExecuter(
            'DELETE FROM refresh_tokens WHERE token_hash = ?',
            [hash('sha256', $refresh)],
            'check'
        );
    }
    set_auth_cookie('access_token', '', time() - 3600);
    set_auth_cookie('refresh_token', '', time() - 3600);
}