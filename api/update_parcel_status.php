<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('rider');
csrf_verify_ajax();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', [], 405);
}

$parcelId = (int) ($_POST['parcel_id'] ?? 0);
$newStatus = $_POST['status'] ?? '';
$remarks  = clean_input($_POST['remarks'] ?? '');
$riderId  = (int) ($_SESSION['rider_id'] ?? 0);

$validStatuses = ['pending', 'out_for_delivery', 'delivered', 'failed'];

if (!$parcelId || !in_array($newStatus, $validStatuses, true)) {
    json_response(false, 'Invalid parcel or status value.', [], 422);
}

// Make sure this parcel actually belongs to the logged-in rider
$stmt = $db->prepare('SELECT id, status, rider_id FROM parcels WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $parcelId]);
$parcel = $stmt->fetch();

if (!$parcel) {
    json_response(false, 'Parcel not found.', [], 404);
}

if ((int) $parcel['rider_id'] !== $riderId) {
    json_response(false, 'This parcel is not assigned to you.', [], 403);
}

// "Delivered" and "Failed" require a proof photo already uploaded for this parcel
if (in_array($newStatus, ['delivered', 'failed'], true)) {
    $photoCheck = $db->prepare('SELECT COUNT(*) AS c FROM delivery_photos WHERE parcel_id = :id');
    $photoCheck->execute([':id' => $parcelId]);
    if ((int) $photoCheck->fetch()['c'] === 0) {
        json_response(false, 'Please upload a proof photo before marking this parcel as ' . status_label($newStatus) . '.', [], 422);
    }
}

$db->beginTransaction();

try {
    $update = $db->prepare('UPDATE parcels SET status = :status, remarks = :remarks WHERE id = :id');
    $update->execute([':status' => $newStatus, ':remarks' => $remarks ?: null, ':id' => $parcelId]);

    $history = $db->prepare(
        'INSERT INTO parcel_status_history (parcel_id, old_status, new_status, changed_by, remarks)
         VALUES (:parcel_id, :old_status, :new_status, :changed_by, :remarks)'
    );
    $history->execute([
        ':parcel_id'  => $parcelId,
        ':old_status' => $parcel['status'],
        ':new_status' => $newStatus,
        ':changed_by' => current_user_id(),
        ':remarks'    => $remarks ?: null,
    ]);

    log_activity($db, current_user_id(), 'parcel_status_update', "Parcel #{$parcelId} set to {$newStatus}");

    $db->commit();
} catch (Exception $e) {
    $db->rollBack();
    error_log('update_parcel_status failed: ' . $e->getMessage());
    json_response(false, 'Could not update parcel status right now.', [], 500);
}

json_response(true, 'Parcel status updated.');
