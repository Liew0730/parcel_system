<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('admin');

$search = clean_input($_GET['search'] ?? '');
$statusFilter = clean_input($_GET['status'] ?? '');

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(u.full_name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search OR r.vehicle_plate_no LIKE :search)';
    $params[':search'] = "%{$search}%";
}

if (in_array($statusFilter, ['online', 'offline'], true)) {
    $where[] = 'r.availability_status = :status';
    $params[':status'] = $statusFilter;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Auto-downgrade riders who stopped sending pings a while ago (stale "online" flag)
$db->exec(
    "UPDATE riders SET availability_status = 'offline'
     WHERE availability_status = 'online'
       AND (last_seen_at IS NULL OR last_seen_at < DATE_SUB(NOW(), INTERVAL " . RIDER_ONLINE_TIMEOUT . " SECOND))"
);

$sql = "SELECT r.id, r.vehicle_type, r.vehicle_plate_no, r.profile_photo, r.availability_status, r.last_seen_at,
               u.id AS user_id, u.full_name, u.email, u.phone,
               (SELECT COUNT(*) FROM parcels p WHERE p.rider_id = r.id AND p.status IN ('pending','out_for_delivery')) AS active_parcels,
               (SELECT COUNT(*) FROM parcels p WHERE p.rider_id = r.id AND p.status = 'delivered') AS completed_parcels
        FROM riders r
        JOIN users u ON u.id = r.user_id
        {$whereSql}
        ORDER BY r.availability_status = 'online' DESC, u.full_name ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$riders = $stmt->fetchAll();

json_response(true, '', ['riders' => $riders]);
