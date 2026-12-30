<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/account_rules.php';
require_post();
$admin = require_admin();

$username = trim($_POST['username'] ?? '');
$email= trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$displayName = trim($_POST['display_name'] ?? '');
$role = $_POST['role'] ?? 'user';
if ($displayName === '') {
    $displayName = $username;
}

$error = username_error($username) ?? email_error($email)
      ?? password_error($password) ?? display_name_error($displayName);
if ($error === null && !in_array($role, ['user', 'admin'], true)) {
    $error = 'Unknown role';
}
if ($error !== null) {
    json_response(['error' => $error], 400);
}

$taken = account_taken_error($username, $email);
if ($taken !== null) {
    json_response(['error' => $taken], 409);
}

// The new user still verifies the email and sets up 2FA at first login.
$userId = (int) DB::queryExecuter(
    'INSERT INTO users (username, email, password_hash, display_name, role) VALUES (?, ?, ?, ?, ?)',
    [$username, $email, password_hash($password, PASSWORD_DEFAULT), $displayName, $role],
    'id'
);

admin_log($admin, "Created $role $username");
json_response(['id' => $userId], 201);
