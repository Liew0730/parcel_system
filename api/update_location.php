<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('rider');
csrf_verify_ajax();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', [], 405);
}

$riderId   = (int) ($_SESSION['rider_id'] ?? 0);
$latitude  = filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT);
$longitude = filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT);
$accuracy  = filter_input(INPUT_POST, 'accuracy', FILTER_VALIDATE_FLOAT);

if (!$riderId) {
    json_response(false, 'Rider profile not found for this account.', [], 400);
}

if ($latitude === false || $latitude === null || $longitude === false || $longitude === null) {
    json_response(false, 'Latitude and longitude are required.', [], 422);
}

$db->beginTransaction();

try {
    // Store the ping for route history
    $stmt = $db->prepare(
        'INSERT INTO rider_locations (rider_id, latitude, longitude, accuracy, recorded_at)
         VALUES (:rider_id, :lat, :lng, :acc, NOW())'
    );
    $stmt->execute([
        ':rider_id' => $riderId,
        ':lat'      => $latitude,
        ':lng'      => $longitude,
        ':acc'      => $accuracy !== false ? $accuracy : null,
    ]);

    // Keep the rider marked online and update last_seen_at
    $update = $db->prepare(
        "UPDATE riders SET availability_status = 'online', last_seen_at = NOW() WHERE id = :id"
    );
    $update->execute([':id' => $riderId]);

    $db->commit();
} catch (Exception $e) {
    $db->rollBack();
    error_log('update_location failed: ' . $e->getMessage());
    json_response(false, 'Could not save location right now.', [], 500);
}

json_response(true, 'Location updated.');
