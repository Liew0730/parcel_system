<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('admin');

$search = clean_input($_GET['search'] ?? '');

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(u.full_name LIKE :search OR al.action LIKE :search OR al.description LIKE :search)';
    $params[':search'] = "%{$search}%";
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT al.*, u.full_name, u.role
        FROM activity_logs al
        JOIN users u ON u.id = al.user_id
        {$whereSql}
        ORDER BY al.created_at DESC
        LIMIT 300";

$stmt = $db->prepare($sql);
$stmt->execute($params);

json_response(true, '', ['logs' => $stmt->fetchAll()]);
