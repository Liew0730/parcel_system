<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_login_ajax();

$parcelId = (int) ($_GET['parcel_id'] ?? 0);

if (!$parcelId) {
    json_response(false, 'Invalid parcel.', [], 422);
}

$stmt = $db->prepare(
    'SELECT p.*, u.full_name AS rider_name, u.phone AS rider_phone
     FROM parcels p
     LEFT JOIN riders r ON r.id = p.rider_id
     LEFT JOIN users u ON u.id = r.user_id
     WHERE p.id = :id'
);
$stmt->execute([':id' => $parcelId]);
$parcel = $stmt->fetch();

if (!$parcel) {
    json_response(false, 'Parcel not found.', [], 404);
}

// Riders may only view their own parcels
if (current_role() === 'rider' && (int) $parcel['rider_id'] !== (int) ($_SESSION['rider_id'] ?? 0)) {
    json_response(false, 'You do not have access to this parcel.', [], 403);
}

$history = $db->prepare(
    'SELECT h.*, u.full_name AS changed_by_name
     FROM parcel_status_history h
     JOIN users u ON u.id = h.changed_by
     WHERE h.parcel_id = :id ORDER BY h.changed_at ASC'
);
$history->execute([':id' => $parcelId]);

$photos = $db->prepare('SELECT id, photo_path, uploaded_at FROM delivery_photos WHERE parcel_id = :id ORDER BY uploaded_at DESC');
$photos->execute([':id' => $parcelId]);
$photoRows = array_map(function ($row) {
    $row['url'] = UPLOAD_URL . $row['photo_path'];
    return $row;
}, $photos->fetchAll());

json_response(true, '', [
    'parcel'  => $parcel,
    'history' => $history->fetchAll(),
    'photos'  => $photoRows,
]);
