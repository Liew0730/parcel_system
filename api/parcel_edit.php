<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('admin');
csrf_verify_ajax();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', [], 405);
}

$parcelId = (int) ($_POST['parcel_id'] ?? 0);

$stmt = $db->prepare('SELECT id FROM parcels WHERE id = :id');
$stmt->execute([':id' => $parcelId]);
if (!$stmt->fetch()) {
    json_response(false, 'Parcel not found.', [], 404);
}

$senderName    = clean_input($_POST['sender_name'] ?? '');
$senderPhone   = clean_input($_POST['sender_phone'] ?? '');
$pickupAddress = clean_input($_POST['pickup_address'] ?? '');
$receiverName  = clean_input($_POST['receiver_name'] ?? '');
$receiverPhone = clean_input($_POST['receiver_phone'] ?? '');
$deliveryAddress = clean_input($_POST['delivery_address'] ?? '');
$weight        = $_POST['parcel_weight_kg'] !== '' ? (float) $_POST['parcel_weight_kg'] : null;
$description   = clean_input($_POST['parcel_description'] ?? '');

if ($senderName === '' || $receiverName === '' || $receiverPhone === '' || $deliveryAddress === '' || $pickupAddress === '') {
    json_response(false, 'Please fill in all required fields.', [], 422);
}

$update = $db->prepare(
    'UPDATE parcels SET sender_name = :sender_name, sender_phone = :sender_phone, pickup_address = :pickup_address,
        receiver_name = :receiver_name, receiver_phone = :receiver_phone, delivery_address = :delivery_address,
        parcel_weight_kg = :weight, parcel_description = :description
     WHERE id = :id'
);

$update->execute([
    ':sender_name'      => $senderName,
    ':sender_phone'     => $senderPhone ?: null,
    ':pickup_address'   => $pickupAddress,
    ':receiver_name'    => $receiverName,
    ':receiver_phone'   => $receiverPhone,
    ':delivery_address' => $deliveryAddress,
    ':weight'           => $weight,
    ':description'      => $description ?: null,
    ':id'               => $parcelId,
]);

log_activity($db, current_user_id(), 'parcel_edit', "Edited parcel #{$parcelId}");

json_response(true, 'Parcel updated successfully.');
