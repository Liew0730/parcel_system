<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('rider');
csrf_verify_ajax();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', [], 405);
}

$parcelId = (int) ($_POST['parcel_id'] ?? 0);
$riderId  = (int) ($_SESSION['rider_id'] ?? 0);

if (!$parcelId) {
    json_response(false, 'Parcel is required.', [], 422);
}

// Confirm ownership
$stmt = $db->prepare('SELECT id FROM parcels WHERE id = :id AND rider_id = :rider_id LIMIT 1');
$stmt->execute([':id' => $parcelId, ':rider_id' => $riderId]);
if (!$stmt->fetch()) {
    json_response(false, 'This parcel is not assigned to you.', [], 403);
}

if (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    json_response(false, 'Please select or capture a photo to upload.', [], 422);
}

$file = $_FILES['photo'];

// ---- Validation ----
if ($file['size'] > MAX_UPLOAD_SIZE) {
    json_response(false, 'Photo is too large. Maximum size is 5MB.', [], 422);
}

$finfo    = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, ALLOWED_IMAGE_TYPES, true)) {
    json_response(false, 'Only JPEG, PNG or WEBP images are allowed.', [], 422);
}

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

$extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mimeType];
$filename  = 'proof_' . $parcelId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg'; // always save as jpg after compression
$destPath  = UPLOAD_DIR . $filename;

if (!compress_and_save_image($file['tmp_name'], $mimeType, $destPath)) {
    json_response(false, 'Could not process the uploaded image.', [], 500);
}

$stmt = $db->prepare(
    'INSERT INTO delivery_photos (parcel_id, rider_id, photo_path) VALUES (:parcel_id, :rider_id, :path)'
);
$stmt->execute([
    ':parcel_id' => $parcelId,
    ':rider_id'  => $riderId,
    ':path'      => $filename,
]);

log_activity($db, current_user_id(), 'photo_upload', "Uploaded proof photo for parcel #{$parcelId}");

json_response(true, 'Photo uploaded successfully.', ['url' => UPLOAD_URL . $filename]);

/**
 * Resize (max 1280px on the longest side) and re-encode as JPEG at 75% quality.
 * Keeps proof photos small without visibly degrading them.
 */
function compress_and_save_image(string $sourcePath, string $mimeType, string $destPath): bool
{
    $image = match ($mimeType) {
        'image/jpeg' => imagecreatefromjpeg($sourcePath),
        'image/png'  => imagecreatefrompng($sourcePath),
        'image/webp' => imagecreatefromwebp($sourcePath),
        default      => false,
    };

    if (!$image) return false;

    $width  = imagesx($image);
    $height = imagesy($image);
    $maxDimension = 1280;

    if ($width > $maxDimension || $height > $maxDimension) {
        $ratio     = min($maxDimension / $width, $maxDimension / $height);
        $newWidth  = (int) round($width * $ratio);
        $newHeight = (int) round($height * $ratio);

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($image);
        $image = $resized;
    }

    $saved = imagejpeg($image, $destPath, 75);
    imagedestroy($image);

    return $saved;
}
