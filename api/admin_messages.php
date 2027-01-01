<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/crypto.php';
$admin = require_admin();

$messages = DB::queryExecuter(
    'SELECT m.id, m.conversation_id, u.display_name AS sender_name, m.body, m.created_at
     FROM messages m
     JOIN users u ON u.id = m.sender_id
     ORDER BY m.id DESC',
    [],
    'fetchall'
);

foreach ($messages as $i => $m) {
    $messages[$i]['body'] = decrypt_message($m['body'], (int) $m['conversation_id']);
}

admin_log($admin, 'Viewed all messages');
json_response(['messages' => $messages]);
