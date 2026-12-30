<?php
require_once __DIR__ . '/db.php';


function username_error(string $username): ?string
{
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        return 'Username must be 3-30 letters, digits or underscores';
    }
    return null;
}

function email_error(string $email): ?string
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        return 'Invalid email address';
    }
    return null;
}

function password_error(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one capital letter';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one number';
    }
    return null;
}

function display_name_error(string $displayName): ?string
{
    if ($displayName === '') {
        return 'Display name is required';
    }
    if (mb_strlen($displayName) > 50) {
        return 'Display name is too long (max 50)';
    }
    return null;
}

function account_taken_error(string $username, string $email): ?string
{
    $existing = DB::queryExecuter(
        'SELECT username FROM users WHERE username = ? OR email = ?',
        [$username, $email],
        'fetch'
    );
    if (!$existing) {
        return null;
    }
    $taken = strcasecmp($existing['username'], $username) === 0 ? 'Username' : 'Email';
    return "$taken is already taken";
}
