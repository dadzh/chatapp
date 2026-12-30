<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/account_rules.php';
require_post();
$admin = require_admin();

$userId      = (int) ($_POST['id'] ?? 0);
$email       = trim($_POST['email'] ?? '');
$displayName = trim($_POST['display_name'] ?? '');
$role        = $_POST['role'] ?? '';
$isActive    = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;

$user = DB::queryExecuter(
    'SELECT id, username, email, display_name, role, is_active FROM users WHERE id = ?',
    [$userId],
    'fetch'
);
if (!$user) {
    json_response(['error' => 'User not found'], 404);
}

$error = email_error($email) ?? display_name_error($displayName);
if ($error === null && !in_array($role, ['user', 'admin'], true)) {
    $error = 'Unknown role';
}
if ($error !== null) {
    json_response(['error' => $error], 400);
}

if ($userId === (int) $admin['id'] && ($role !== 'admin' || !$isActive)) {
    json_response(['error' => 'You cannot demote or deactivate yourself'], 400);
}

$sameEmail = DB::queryExecuter(
    'SELECT id FROM users WHERE email = ? AND id <> ?',
    [$email, $userId],
    'fetch'
);
if ($sameEmail) {
    json_response(['error' => 'Email is already taken'], 409);
}

$emailChanged = strcasecmp($email, $user['email']) !== 0;

DB::queryExecuter(
    'UPDATE users SET email = ?, display_name = ?, role = ?, is_active = ? WHERE id = ?',
    [$email, $displayName, $role, $isActive, $userId],
    'check'
);

if ($emailChanged) {
    // The new address must be verified at the next login.
    DB::queryExecuter(
        'UPDATE users SET email_verified = 0, email_code_hash = NULL, email_code_expires = NULL WHERE id = ?',
        [$userId],
        'check'
    );
}
if ($emailChanged || !$isActive) {
    DB::queryExecuter('DELETE FROM refresh_tokens WHERE user_id = ?', [$userId], 'check');
}

$changes = [];
if ($emailChanged) {
    $changes[] = 'email';
}
if ($displayName !== $user['display_name']) {
    $changes[] = 'display name';
}
if ($role !== $user['role']) {
    $changes[] = "role to $role";
}
if ($isActive !== (int) $user['is_active']) {
    $changes[] = $isActive ? 'reactivated' : 'deactivated';
}
if ($changes) {
    admin_log($admin, "Changed user {$user['username']}: " . implode(', ', $changes));
}

json_response(['ok' => true]);
