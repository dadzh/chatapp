<?php
require_once __DIR__ . '/helpers.php';
require_admin();

$entries = DB::queryExecuter(
    'SELECT admin_name, action, created_at FROM admin_log ORDER BY id DESC LIMIT 100',
    [],
    'fetchall'
);

json_response(['entries' => $entries]);
