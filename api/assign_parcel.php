<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('admin');
csrf_verify_ajax();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', [], 405);
}

$parcelId = (int) ($_POST['parcel_id'] ?? 0);
$riderId  = (int) ($_POST['rider_id'] ?? 0);

if (!$parcelId || !$riderId) {
    json_response(false, 'Parcel and rider are required.', [], 422);
}

$riderCheck = $db->prepare('SELECT id FROM riders WHERE id = :id');
$riderCheck->execute([':id' => $riderId]);
if (!$riderCheck->fetch()) {
    json_response(false, 'Selected rider does not exist.', [], 404);
}

$parcelCheck = $db->prepare('SELECT id, status FROM parcels WHERE id = :id');
$parcelCheck->execute([':id' => $parcelId]);
$parcel = $parcelCheck->fetch();
if (!$parcel) {
    json_response(false, 'Parcel not found.', [], 404);
}

$db->beginTransaction();

try {
    $update = $db->prepare('UPDATE parcels SET rider_id = :rider_id, status = IF(status = "pending", "pending", status) WHERE id = :id');
    $update->execute([':rider_id' => $riderId, ':id' => $parcelId]);

    log_activity($db, current_user_id(), 'parcel_assign', "Assigned parcel #{$parcelId} to rider #{$riderId}");

    $db->commit();
} catch (Exception $e) {
    $db->rollBack();
    error_log('assign_parcel failed: ' . $e->getMessage());
    json_response(false, 'Could not assign parcel right now.', [], 500);
}

json_response(true, 'Rider assigned to parcel.');
