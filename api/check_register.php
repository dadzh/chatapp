<?php
require_once __DIR__ . '/helpers.php';

$username = trim($_GET['username'] ?? '');
$email    = trim($_GET['email'] ?? '');

if ($username !== '') {
    $row = DB::queryExecuter('SELECT id FROM users WHERE username = ?', [$username], 'fetch');
} elseif ($email !== '') {
    $row = DB::queryExecuter('SELECT id FROM users WHERE email = ?', [$email], 'fetch');
} else {
    json_response(['error' => 'Nothing to check'], 400);
}

json_response(['available' => !$row]);