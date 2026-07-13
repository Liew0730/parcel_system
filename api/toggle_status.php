<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('rider');
csrf_verify_ajax();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', [], 405);
}

$riderId = (int) ($_SESSION['rider_id'] ?? 0);
$status  = $_POST['status'] ?? '';

if (!in_array($status, ['online', 'offline'], true)) {
    json_response(false, 'Invalid status value.', [], 422);
}

if (!$riderId) {
    json_response(false, 'Rider profile not found for this account.', [], 400);
}

$stmt = $db->prepare('UPDATE riders SET availability_status = :status, last_seen_at = NOW() WHERE id = :id');
$stmt->execute([':status' => $status, ':id' => $riderId]);

log_activity($db, current_user_id(), 'status_change', "Rider went {$status}");

json_response(true, 'Status updated.', ['status' => $status]);
