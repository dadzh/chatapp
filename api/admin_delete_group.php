<?php
require_once __DIR__ . '/helpers.php';
require_post();
$admin = require_admin();

$groupId = (int) ($_POST['id'] ?? 0);
$group = DB::queryExecuter(
    'SELECT name FROM conversations WHERE id = ? AND is_group = 1',
    [$groupId],
    'fetch'
);
if (!$group) {
    json_response(['error' => 'Group not found'], 404);
}

DB::queryExecuter('DELETE FROM conversations WHERE id = ?', [$groupId], 'check');
admin_log($admin, "Deleted group {$group['name']}");

json_response(['ok' => true]);
