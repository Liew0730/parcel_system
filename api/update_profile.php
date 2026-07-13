<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_login_ajax();
csrf_verify_ajax();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', [], 405);
}

$userId = current_user_id();

$fullName = clean_input($_POST['full_name'] ?? '');
$phone    = clean_input($_POST['phone'] ?? '');
$vehicleType = clean_input($_POST['vehicle_type'] ?? '');
$vehiclePlate = clean_input($_POST['vehicle_plate_no'] ?? '');

if ($fullName === '') {
    json_response(false, 'Full name is required.', [], 422);
}

$db->beginTransaction();

try {
    $update = $db->prepare('UPDATE users SET full_name = :name, phone = :phone WHERE id = :id');
    $update->execute([':name' => $fullName, ':phone' => $phone ?: null, ':id' => $userId]);
    $_SESSION['full_name'] = $fullName;

    if (current_role() === 'rider' && !empty($_SESSION['rider_id'])) {
        $riderUpdate = $db->prepare(
            'UPDATE riders SET vehicle_type = :vtype, vehicle_plate_no = :vplate WHERE id = :id'
        );
        $riderUpdate->execute([
            ':vtype'  => $vehicleType ?: null,
            ':vplate' => $vehiclePlate ?: null,
            ':id'     => $_SESSION['rider_id'],
        ]);

        // Optional profile photo upload
        if (!empty($_FILES['profile_photo']['name']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_photo'];

            if ($file['size'] > MAX_UPLOAD_SIZE) {
                throw new RuntimeException('Photo is too large. Maximum size is 5MB.');
            }

            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, ALLOWED_IMAGE_TYPES, true)) {
                throw new RuntimeException('Only JPEG, PNG or WEBP images are allowed.');
            }

            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }

            $filename = 'avatar_' . $_SESSION['rider_id'] . '_' . time() . '.jpg';
            $destPath = UPLOAD_DIR . $filename;

            $source = match ($mimeType) {
                'image/jpeg' => imagecreatefromjpeg($file['tmp_name']),
                'image/png'  => imagecreatefrompng($file['tmp_name']),
                'image/webp' => imagecreatefromwebp($file['tmp_name']),
            };

            imagejpeg($source, $destPath, 80);
            imagedestroy($source);

            $photoUpdate = $db->prepare('UPDATE riders SET profile_photo = :photo WHERE id = :id');
            $photoUpdate->execute([':photo' => $filename, ':id' => $_SESSION['rider_id']]);
        }
    }

    // Optional password change
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword     = $_POST['new_password'] ?? '';

    if ($newPassword !== '') {
        $userStmt = $db->prepare('SELECT password_hash FROM users WHERE id = :id');
        $userStmt->execute([':id' => $userId]);
        $user = $userStmt->fetch();

        if (!password_verify($currentPassword, $user['password_hash'])) {
            throw new RuntimeException('Current password is incorrect.');
        }

        if (strlen($newPassword) < 8) {
            throw new RuntimeException('New password must be at least 8 characters.');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $passUpdate = $db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $passUpdate->execute([':hash' => $newHash, ':id' => $userId]);
    }

    log_activity($db, $userId, 'profile_update', 'Profile updated');

    $db->commit();
} catch (RuntimeException $e) {
    $db->rollBack();
    json_response(false, $e->getMessage(), [], 422);
} catch (Exception $e) {
    $db->rollBack();
    error_log('update_profile failed: ' . $e->getMessage());
    json_response(false, 'Could not update profile right now.', [], 500);
}

json_response(true, 'Profile updated successfully.');
