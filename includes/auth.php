<?php
/**
 * Authentication / authorization guards.
 * config.php must already be loaded (session is started there).
 */

function is_logged_in(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function current_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

/**
 * Redirect to login if not authenticated at all.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

/**
 * Redirect to login if not authenticated as the given role.
 * Used at the top of every admin/*.php and rider/*.php page.
 */
function require_role(string $role): void
{
    require_login();

    if (current_role() !== $role) {
        // Logged in but wrong role - send to their own dashboard instead of login
        $target = current_role() === 'admin' ? '/admin/index.php' : '/rider/index.php';
        header('Location: ' . BASE_URL . $target);
        exit;
    }
}

/**
 * Same idea but for AJAX endpoints - returns JSON 401/403 instead of redirecting.
 */
function require_login_ajax(): void
{
    if (!is_logged_in()) {
        json_response(false, 'Not authenticated. Please log in again.', [], 401);
    }
}

function require_role_ajax(string $role): void
{
    require_login_ajax();

    if (current_role() !== $role) {
        json_response(false, 'You do not have permission to perform this action.', [], 403);
    }
}
