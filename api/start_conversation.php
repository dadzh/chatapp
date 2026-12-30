<?php
require_once __DIR__ . '/helpers.php';
require_post();

$userId  = require_login();
$otherId = (int) ($_POST['user_id'] ?? 0);

if ($otherId === $userId) {
    json_response(['error' => 'You cannot start a chat with yourself'], 400);
}
$other = DB::queryExecuter('SELECT id FROM users WHERE id = ? AND is_active = 1', [$otherId], 'fetch');
if (!$other) {
    json_response(['error' => 'User not found'], 404);
}

$directKey = min($userId, $otherId) . ':' . max($userId, $otherId);

$existing = DB::queryExecuter(
    'SELECT id FROM conversations WHERE direct_key = ?',
    [$directKey],
    'fetch'
);
if ($existing) {
    json_response(['conversation_id' => (int) $existing['id']]);
}

$conversationId = (int) DB::queryExecuter(
    'INSERT INTO conversations (is_group, direct_key, created_by) VALUES (0, ?, ?)',
    [$directKey, $userId],
    'id'
);
DB::queryExecuter(
    'INSERT INTO conversation_members (conversation_id, user_id) VALUES (?, ?), (?, ?)',
    [$conversationId, $userId, $conversationId, $otherId],
    'check'
);

json_response(['conversation_id' => $conversationId], 201);