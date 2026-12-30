<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/email_code.php';
require_once __DIR__ . '/account_rules.php';
require_post();

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$displayName = trim($_POST['display_name'] ?? '');
if ($displayName === '') {
    $displayName = $username;
}

$error = username_error($username) ?? email_error($email)
      ?? password_error($password) ?? display_name_error($displayName);
if ($error !== null) {
    json_response(['error' => $error], 400);
}

$taken = account_taken_error($username, $email);
if ($taken !== null) {
    json_response(['error' => $taken], 409);
}

$userId = (int) DB::queryExecuter(
    'INSERT INTO users (username, email, password_hash, display_name) VALUES (?, ?, ?, ?)',
    [$username, $email, password_hash($password, PASSWORD_DEFAULT), $displayName],
    'id'
);

set_auth_state('pending_email_user_id', $userId);

$sent = send_verification_code($userId, $email, $displayName);

json_response(['next' => 'verify_email', 'email_sent' => $sent], 201);

json_response([
    'user' => ['id' => $userId, 'username' => $username, 'display_name' => $displayName],
], 201);