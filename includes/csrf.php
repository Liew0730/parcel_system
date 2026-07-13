<?php
/**
 * CSRF protection helpers.
 * A single token is kept per session and reused across forms/AJAX calls.
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Outputs a hidden input field for use inside <form> tags.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Validates a submitted token against the one stored in session.
 * Works for both regular POST forms and AJAX requests (header or field).
 */
function csrf_verify(): bool
{
    $submitted = $_POST['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? '';

    if (empty($_SESSION['csrf_token']) || empty($submitted)) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Convenience guard for AJAX endpoints - halts with a JSON error on failure.
 */
function csrf_verify_ajax(): void
{
    if (!csrf_verify()) {
        json_response(false, 'Invalid or expired security token. Please refresh the page.', [], 419);
    }
}
