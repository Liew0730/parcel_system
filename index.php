<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Already logged in? send straight to the correct dashboard
if (is_logged_in()) {
    $target = current_role() === 'admin' ? '/admin/index.php' : '/rider/index.php';
    header('Location: ' . BASE_URL . $target);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Parcel Delivery Management System</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <span class="logo-icon">📦</span>
            <h1>ParcelMS</h1>
            <p>Parcel Delivery Management System</p>
        </div>

        <div id="loginAlert" class="alert alert-error" style="display:none;"></div>

        <form id="loginForm" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required autofocus placeholder="you@example.com">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter your password">
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="loginBtn">Sign In</button>
        </form>

        <p class="auth-hint">Demo accounts &mdash; admin@parcelms.com / ahmad@parcelms.com (password: password123)</p>
    </div>
</div>

<script src="assets/js/main.js"></script>
<script>
document.getElementById('loginForm').addEventListener('submit', function (e) {
    e.preventDefault();

    const btn = document.getElementById('loginBtn');
    const alertBox = document.getElementById('loginAlert');
    alertBox.style.display = 'none';
    btn.disabled = true;
    btn.textContent = 'Signing in...';

    const formData = new FormData(this);

    fetch('api/login.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                window.location.href = res.data.redirect;
            } else {
                alertBox.textContent = res.message;
                alertBox.style.display = 'block';
                btn.disabled = false;
                btn.textContent = 'Sign In';
            }
        })
        .catch(() => {
            alertBox.textContent = 'Something went wrong. Please try again.';
            alertBox.style.display = 'block';
            btn.disabled = false;
            btn.textContent = 'Sign In';
        });
});
</script>
</body>
</html>
