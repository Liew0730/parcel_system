<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('admin');
csrf_verify_ajax();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', [], 405);
}

$senderName    = clean_input($_POST['sender_name'] ?? '');
$senderPhone   = clean_input($_POST['sender_phone'] ?? '');
$pickupAddress = clean_input($_POST['pickup_address'] ?? '');
$receiverName  = clean_input($_POST['receiver_name'] ?? '');
$receiverPhone = clean_input($_POST['receiver_phone'] ?? '');
$deliveryAddress = clean_input($_POST['delivery_address'] ?? '');
$weight        = $_POST['parcel_weight_kg'] !== '' ? (float) $_POST['parcel_weight_kg'] : null;
$description   = clean_input($_POST['parcel_description'] ?? '');
$riderId       = !empty($_POST['rider_id']) ? (int) $_POST['rider_id'] : null;

if ($senderName === '' || $receiverName === '' || $receiverPhone === '' || $deliveryAddress === '' || $pickupAddress === '') {
    json_response(false, 'Please fill in all required fields.', [], 422);
}

// Generate a tracking number, retry on the rare collision
do {
    $trackingNumber = generate_tracking_number();
    $check = $db->prepare('SELECT COUNT(*) c FROM parcels WHERE tracking_number = :t');
    $check->execute([':t' => $trackingNumber]);
} while ((int) $check->fetch()['c'] > 0);

$stmt = $db->prepare(
    'INSERT INTO parcels
        (tracking_number, sender_name, sender_phone, pickup_address, receiver_name, receiver_phone,
         delivery_address, parcel_weight_kg, parcel_description, rider_id, status, created_by)
     VALUES
        (:tracking_number, :sender_name, :sender_phone, :pickup_address, :receiver_name, :receiver_phone,
         :delivery_address, :weight, :description, :rider_id, "pending", :created_by)'
);

$stmt->execute([
    ':tracking_number'   => $trackingNumber,
    ':sender_name'       => $senderName,
    ':sender_phone'      => $senderPhone ?: null,
    ':pickup_address'    => $pickupAddress,
    ':receiver_name'     => $receiverName,
    ':receiver_phone'    => $receiverPhone,
    ':delivery_address'  => $deliveryAddress,
    ':weight'            => $weight,
    ':description'       => $description ?: null,
    ':rider_id'          => $riderId,
    ':created_by'        => current_user_id(),
]);

$parcelId = (int) $db->lastInsertId();

// Log the initial status entry
$history = $db->prepare(
    'INSERT INTO parcel_status_history (parcel_id, old_status, new_status, changed_by, remarks)
     VALUES (:parcel_id, NULL, "pending", :changed_by, "Parcel created")'
);
$history->execute([':parcel_id' => $parcelId, ':changed_by' => current_user_id()]);

log_activity($db, current_user_id(), 'parcel_create', "Created parcel {$trackingNumber}");

json_response(true, 'Parcel created successfully.', ['tracking_number' => $trackingNumber, 'parcel_id' => $parcelId]);
