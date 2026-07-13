<?php
/**
 * Global application configuration
 */

// Base URL of the app - update to match your server path
define('BASE_URL', '/parcel-system');

// Upload settings for delivery proof photos
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/proofs/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/proofs/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// Location tracking
define('LOCATION_UPDATE_INTERVAL', 15); // seconds, used by frontend JS
define('RIDER_ONLINE_TIMEOUT', 90);     // seconds of silence before rider is treated as offline

// Session lifetime (seconds)
define('SESSION_LIFETIME', 8 * 60 * 60); // 8 hours

// Timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Session cookie hardening - must run before session_start()
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Basic error visibility toggle - turn off in production
error_reporting(E_ALL);
ini_set('display_errors', '0'); // never show raw errors to end users
ini_set('log_errors', '1');
