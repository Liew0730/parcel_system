<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('admin');

$dateFrom = clean_input($_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days')));
$dateTo   = clean_input($_GET['date_to'] ?? date('Y-m-d'));

// Daily parcel counts by status, for a simple bar/line chart on the frontend
$dailyStmt = $db->prepare(
    "SELECT DATE(created_at) AS day, status, COUNT(*) AS total
     FROM parcels
     WHERE DATE(created_at) BETWEEN :from AND :to
     GROUP BY DATE(created_at), status
     ORDER BY day ASC"
);
$dailyStmt->execute([':from' => $dateFrom, ':to' => $dateTo]);

// Per-rider performance summary
$riderStmt = $db->prepare(
    "SELECT u.full_name,
            COUNT(p.id) AS total_assigned,
            SUM(p.status = 'delivered') AS delivered,
            SUM(p.status = 'failed') AS failed,
            SUM(p.status IN ('pending','out_for_delivery')) AS in_progress
     FROM riders r
     JOIN users u ON u.id = r.user_id
     LEFT JOIN parcels p ON p.rider_id = r.id AND DATE(p.created_at) BETWEEN :from AND :to
     GROUP BY r.id, u.full_name
     ORDER BY delivered DESC"
);
$riderStmt->execute([':from' => $dateFrom, ':to' => $dateTo]);

json_response(true, '', [
    'daily'        => $dailyStmt->fetchAll(),
    'rider_summary' => $riderStmt->fetchAll(),
    'date_from'    => $dateFrom,
    'date_to'      => $dateTo,
]);
