<?php
require_once __DIR__ . '/helpers.php';
require_admin();

$users = DB::queryExecuter(
    'SELECT id, username, display_name, email, role, is_active, email_verified, totp_enabled, created_at
     FROM users ORDER BY username',
    [],
    'fetchall'
);

json_response(['users' => $users]);
