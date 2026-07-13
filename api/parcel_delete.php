<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('admin');
csrf_verify_ajax();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', [], 405);
}

$parcelId = (int) ($_POST['parcel_id'] ?? 0);

if (!$parcelId) {
    json_response(false, 'Invalid parcel.', [], 422);
}

// Clean up proof photo files from disk before removing the DB rows
$photos = $db->prepare('SELECT photo_path FROM delivery_photos WHERE parcel_id = :id');
$photos->execute([':id' => $parcelId]);
foreach ($photos->fetchAll() as $photo) {
    $path = UPLOAD_DIR . $photo['photo_path'];
    if (is_file($path)) {
        @unlink($path);
    }
}

// FK constraints (ON DELETE CASCADE) take care of status_history and delivery_photos rows
$stmt = $db->prepare('DELETE FROM parcels WHERE id = :id');
$stmt->execute([':id' => $parcelId]);

log_activity($db, current_user_id(), 'parcel_delete', "Deleted parcel #{$parcelId}");

json_response(true, 'Parcel deleted.');
