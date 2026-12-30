<?php
require_once __DIR__ . '/helpers.php';
require_post();

$userId = require_login();
$conversationId = (int) ($_POST['conversation_id'] ?? 0);

require_member($conversationId, $userId);

$conversation = DB::queryExecuter(
    'SELECT is_group, created_by FROM conversations WHERE id = ?',
    [$conversationId],
    'fetch'
);

if (!$conversation['is_group']) {
    DB::queryExecuter('DELETE FROM conversations WHERE id = ?', [$conversationId], 'check');
    json_response(['ok' => true]);
}

if ((int) $conversation['created_by'] === $userId) {
    DB::queryExecuter('DELETE FROM conversations WHERE id = ?', [$conversationId], 'check');
    json_response(['ok' => true]);
}

// Not the creator: only leave the group
DB::queryExecuter(
    'DELETE FROM conversation_members WHERE conversation_id = ? AND user_id = ?',
    [$conversationId, $userId],
    'check'
);

$left = DB::queryExecuter(
    'SELECT COUNT(*) AS n FROM conversation_members WHERE conversation_id = ?',
    [$conversationId],
    'fetch'
);
if ((int) $left['n'] === 0) {
    DB::queryExecuter('DELETE FROM conversations WHERE id = ?', [$conversationId], 'check');
}

json_response(['ok' => true]);