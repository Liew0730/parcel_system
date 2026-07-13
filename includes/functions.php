<?php
/**
 * Shared helper functions used across the app
 */

/**
 * Clean a string input - trims whitespace and strips tags.
 */
function clean_input(string $value): string
{
    return trim(strip_tags($value));
}

/**
 * Send a JSON response and stop execution.
 */
function json_response(bool $success, string $message = '', array $data = [], int $httpCode = 200): void
{
    http_response_code($httpCode);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ]);
    exit;
}

/**
 * Generate a unique parcel tracking number, e.g. PCL-20260708-4F82A1
 */
function generate_tracking_number(): string
{
    $date   = date('Ymd');
    $random = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    return "PCL-{$date}-{$random}";
}

/**
 * Human readable status label for the enum values stored in DB.
 */
function status_label(string $status): string
{
    $labels = [
        'pending'          => 'Pending',
        'out_for_delivery' => 'Out for Delivery',
        'delivered'        => 'Delivered',
        'failed'           => 'Failed Delivery',
        'online'           => 'Online',
        'offline'          => 'Offline',
    ];

    return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

/**
 * CSS class used to color-code a status badge.
 */
function status_badge_class(string $status): string
{
    $map = [
        'pending'          => 'badge-warning',
        'out_for_delivery' => 'badge-info',
        'delivered'        => 'badge-success',
        'failed'           => 'badge-danger',
        'online'           => 'badge-success',
        'offline'          => 'badge-muted',
    ];

    return $map[$status] ?? 'badge-muted';
}

/**
 * Record an entry in the activity_logs table.
 */
function log_activity(PDO $db, int $userId, string $action, string $description = ''): void
{
    $stmt = $db->prepare(
        'INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (:user_id, :action, :description, :ip)'
    );
    $stmt->execute([
        ':user_id'     => $userId,
        ':action'      => $action,
        ':description' => $description,
        ':ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

/**
 * Time-ago formatting for the admin dashboard (e.g. "3 min ago").
 */
function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);

    if ($diff < 60)   return $diff . 's ago';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';

    return floor($diff / 86400) . 'd ago';
}

/**
 * Escape output for safe HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
