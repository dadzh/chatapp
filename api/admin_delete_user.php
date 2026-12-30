<?php
require_once __DIR__ . '/helpers.php';
require_post();
$admin = require_admin();

$userId = (int) ($_POST['id'] ?? 0);
if ($userId === (int) $admin['id']) {
    json_response(['error' => 'You cannot delete yourself'], 400);
}

$user = DB::queryExecuter('SELECT username FROM users WHERE id = ?', [$userId], 'fetch');
if (!$user) {
    json_response(['error' => 'User not found'], 404);
}

$con = DB::getInstance()->getConnection();
$con->beginTransaction();
try {
    // A direct chat makes no sense with one person left.
    DB::queryExecuter(
        'DELETE c FROM conversations c
         JOIN conversation_members m ON m.conversation_id = c.id
         WHERE c.is_group = 0 AND m.user_id = ?',
        [$userId],
        'check'
    );
    // The database also removes the user's messages, memberships and logins.
    DB::queryExecuter('DELETE FROM users WHERE id = ?', [$userId], 'check');
    admin_log($admin, "Deleted user {$user['username']}");
    $con->commit();
} catch (Throwable $e) {
    $con->rollBack();
    throw $e;
}

json_response(['ok' => true]);
