<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_login_ajax();

$role   = current_role();
$search = clean_input($_GET['search'] ?? '');
$status = clean_input($_GET['status'] ?? '');

$where  = [];
$params = [];

if ($role === 'rider') {
    $where[] = 'p.rider_id = :rider_id';
    $params[':rider_id'] = $_SESSION['rider_id'] ?? 0;
} elseif (!empty($_GET['rider_id'])) {
    $where[] = 'p.rider_id = :rider_id';
    $params[':rider_id'] = (int) $_GET['rider_id'];
}

if ($search !== '') {
    $where[] = '(p.tracking_number LIKE :search OR p.receiver_name LIKE :search OR p.receiver_phone LIKE :search OR p.sender_name LIKE :search)';
    $params[':search'] = "%{$search}%";
}

if ($status !== '' && in_array($status, ['pending', 'out_for_delivery', 'delivered', 'failed'], true)) {
    $where[] = 'p.status = :status';
    $params[':status'] = $status;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT p.*, u.full_name AS rider_name, r.id AS rider_id
        FROM parcels p
        LEFT JOIN riders r ON r.id = p.rider_id
        LEFT JOIN users u ON u.id = r.user_id
        {$whereSql}
        ORDER BY p.created_at DESC
        LIMIT 200";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$parcels = $stmt->fetchAll();

json_response(true, '', ['parcels' => $parcels]);
