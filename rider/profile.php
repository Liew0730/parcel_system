<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('rider');

$pageTitle  = 'My Profile';
$activePage = 'profile';

$stmt = $db->prepare(
    'SELECT u.full_name, u.email, u.phone, r.vehicle_type, r.vehicle_plate_no, r.profile_photo, r.availability_status
     FROM users u JOIN riders r ON r.user_id = u.id
     WHERE u.id = :id'
);
$stmt->execute([':id' => current_user_id()]);
$profile = $stmt->fetch();
$riderStatus = $profile['availability_status'] ?? 'offline';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/sidebar.php';
?>
<div class="main-content">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="page-body">
        <div class="card">
            <div class="card-body">
                <div class="profile-header">
                    <div class="profile-avatar-lg">
                        <?php if (!empty($profile['profile_photo'])): ?>
                            <img src="<?= UPLOAD_URL . e($profile['profile_photo']) ?>" alt="Profile photo">
                        <?php else: ?>
                            <?= strtoupper(substr($profile['full_name'], 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3><?= e($profile['full_name']) ?></h3>
                        <p class="text-muted"><?= e($profile['email']) ?></p>
                    </div>
                </div>

                <form onsubmit="submitProfileUpdate(event)" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" value="<?= e($profile['full_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" value="<?= e($profile['phone']) ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Vehicle Type</label>
                            <select name="vehicle_type">
                                <?php $vt = $profile['vehicle_type'] ?? ''; ?>
                                <option value="Motorcycle" <?= $vt === 'Motorcycle' ? 'selected' : '' ?>>Motorcycle</option>
                                <option value="Car" <?= $vt === 'Car' ? 'selected' : '' ?>>Car</option>
                                <option value="Van" <?= $vt === 'Van' ? 'selected' : '' ?>>Van</option>
                                <option value="Bicycle" <?= $vt === 'Bicycle' ? 'selected' : '' ?>>Bicycle</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Vehicle Plate Number</label>
                            <input type="text" name="vehicle_plate_no" value="<?= e($profile['vehicle_plate_no']) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Profile Photo</label>
                        <input type="file" name="profile_photo" accept="image/*">
                    </div>

                    <hr style="border:none;border-top:1px solid var(--border-color);margin:20px 0;">
                    <h4 class="mb-10">Change Password</h4>
                    <p class="text-muted mb-10">Leave blank if you don't want to change your password.</p>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password">
                        </div>
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" minlength="8">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require __DIR__ . '/includes/footer.php';
?>
