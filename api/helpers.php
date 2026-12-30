<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/jwt.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Server error'], 500);
});

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['error' => 'POST required'], 405);
    }

    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        json_response(['error' => 'Invalid security token, please reload the page'], 403);
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function require_login(): int
{
    $userId = current_user_id();
    if ($userId === null) {
        json_response(['error' => 'Not logged in'], 401);
    }
    if (!user_is_active($userId)) {
        revoke_tokens();
        json_response(['error' => 'Not logged in'], 401);
    }
    return $userId;
}

function user_is_active(int $userId): bool
{
    $user = DB::queryExecuter('SELECT is_active FROM users WHERE id = ?', [$userId], 'fetch');
    return $user && $user['is_active'];
}

// Checks the database on every request, so a demoted admin loses access at once.
function require_admin(): array
{
    $userId = require_login();
    $admin = DB::queryExecuter('SELECT id, username, role FROM users WHERE id = ?', [$userId], 'fetch');
    if (!$admin || $admin['role'] !== 'admin') {
        json_response(['error' => 'Admins only'], 403);
    }
    return $admin;
}

function admin_log(array $admin, string $action): void
{
    DB::queryExecuter(
        'INSERT INTO admin_log (admin_id, admin_name, action) VALUES (?, ?, ?)',
        [$admin['id'], $admin['username'], mb_substr($action, 0, 255)],
        'check'
    );
}

function require_member(int $conversationId, int $userId): void
{
    $member = DB::queryExecuter(
        'SELECT 1 FROM conversation_members WHERE conversation_id = ? AND user_id = ?',
        [$conversationId, $userId],
        'fetch'
    );
    if (!$member) {
        json_response(['error' => 'Conversation not found'], 404);
    }
}

const AUTH_STATES = ['pending_email_user_id', 'pending_enroll_user_id', 'pending_totp_user_id'];

function clear_auth_states(): void
{
    foreach (AUTH_STATES as $key) {
        unset($_SESSION[$key]);
    }
}

function set_auth_state(string $state, int $userId): void
{
    clear_auth_states();
    session_regenerate_id(true);
    $_SESSION[$state] = $userId;
}

function require_pending(string $state): int
{
    if (empty($_SESSION[$state])) {
        json_response(['error' => 'Your session expired, please log in again'], 401);
    }
    return (int) $_SESSION[$state];
}

function complete_login(int $userId): void
{
    clear_auth_states();
    if (!user_is_active($userId)) {
        json_response(['error' => 'This account has been deactivated'], 403);
    }
    session_regenerate_id(true);
    issue_tokens($userId);
}