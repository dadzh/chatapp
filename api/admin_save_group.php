<?php
require_once __DIR__ . '/helpers.php';
require_post();
$admin = require_admin();

$groupId = (int) ($_POST['id'] ?? 0);
$name    = trim($_POST['name'] ?? '');
$userIds = $_POST['user_ids'] ?? [];

if ($name === '' || mb_strlen($name) > 80) {
    json_response(['error' => 'Group name must be 1-80 characters'], 400);
}
if (!is_array($userIds) || count($userIds) === 0) {
    json_response(['error' => 'Choose at least one member'], 400);
}
$userIds = array_values(array_unique(array_map('intval', $userIds)));

foreach ($userIds as $userId) {
    if (!DB::queryExecuter('SELECT id FROM users WHERE id = ?', [$userId], 'fetch')) {
        json_response(['error' => 'User not found'], 404);
    }
}

$group = null;
if ($groupId !== 0) {
    $group = DB::queryExecuter(
        'SELECT name, created_by FROM conversations WHERE id = ? AND is_group = 1',
        [$groupId],
        'fetch'
    );
    if (!$group) {
        json_response(['error' => 'Group not found'], 404);
    }
}

$con = DB::getInstance()->getConnection();
$con->beginTransaction();
try {
    $current = [];
    if ($group) {
        DB::queryExecuter('UPDATE conversations SET name = ? WHERE id = ?', [$name, $groupId], 'check');
        $rows = DB::queryExecuter(
            'SELECT user_id FROM conversation_members WHERE conversation_id = ?',
            [$groupId],
            'fetchall'
        );
        $current = array_map('intval', array_column($rows, 'user_id'));
        if ($group['created_by'] !== null && !in_array((int) $group['created_by'], $userIds, true)) {
            DB::queryExecuter('UPDATE conversations SET created_by = NULL WHERE id = ?', [$groupId], 'check');
        }
    } else {
        // No owner: members can leave, and only admins can delete the group.
        $groupId = (int) DB::queryExecuter(
            'INSERT INTO conversations (is_group, name) VALUES (1, ?)',
            [$name],
            'id'
        );
    }

    foreach (array_diff($userIds, $current) as $userId) {
        DB::queryExecuter(
            'INSERT INTO conversation_members (conversation_id, user_id) VALUES (?, ?)',
            [$groupId, $userId],
            'check'
        );
    }
    foreach (array_diff($current, $userIds) as $userId) {
        DB::queryExecuter(
            'DELETE FROM conversation_members WHERE conversation_id = ? AND user_id = ?',
            [$groupId, $userId],
            'check'
        );
    }
    admin_log($admin, ($group ? 'Changed' : 'Created') . " group $name");
    $con->commit();
} catch (Throwable $e) {
    $con->rollBack();
    throw $e;
}

json_response(['id' => $groupId], $group ? 200 : 201);
