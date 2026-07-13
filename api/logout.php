<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    // If a rider logs out, flip them offline automatically
    if (current_role() === 'rider' && !empty($_SESSION['rider_id'])) {
        $stmt = $db->prepare("UPDATE riders SET availability_status = 'offline' WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['rider_id']]);
    }

    log_activity($db, current_user_id(), 'logout', 'User logged out');
}

$_SESSION = [];
session_destroy();

header('Location: ' . BASE_URL . '/index.php');
exit;
