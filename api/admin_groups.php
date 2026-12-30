<?php
require_once __DIR__ . '/helpers.php';
require_admin();

// Admins see who is in a group, but never its messages.
$groups = DB::queryExecuter(
    'SELECT c.id, c.name, c.created_at, u.username AS created_by
     FROM conversations c
     LEFT JOIN users u ON u.id = c.created_by
     WHERE c.is_group = 1
     ORDER BY c.name, c.id',
    [],
    'fetchall'
);
$members = DB::queryExecuter(
    'SELECT m.conversation_id, m.user_id
     FROM conversation_members m
     JOIN conversations c ON c.id = m.conversation_id
     WHERE c.is_group = 1',
    [],
    'fetchall'
);

$byGroup = [];
foreach ($members as $m) {
    $byGroup[$m['conversation_id']][] = (int) $m['user_id'];
}
foreach ($groups as $i => $g) {
    $groups[$i]['member_ids'] = $byGroup[$g['id']] ?? [];
}

json_response(['groups' => $groups]);
