<?php
$activePage = $activePage ?? '';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <span>📦</span> ParcelMS
    </div>
    <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>/rider/index.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
            <span class="icon">🏠</span> My Deliveries
        </a>
        <a href="<?= BASE_URL ?>/rider/history.php" class="<?= $activePage === 'history' ? 'active' : '' ?>">
            <span class="icon">🕘</span> Delivery History
        </a>
        <a href="<?= BASE_URL ?>/rider/profile.php" class="<?= $activePage === 'profile' ? 'active' : '' ?>">
            <span class="icon">👤</span> My Profile
        </a>
    </nav>
</aside>
