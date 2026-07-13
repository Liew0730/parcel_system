<?php
// Expects $activePage to be set by the including page (e.g. 'dashboard', 'riders'...)
$activePage = $activePage ?? '';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <span>📦</span> ParcelMS
    </div>
    <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>/admin/index.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
            <span class="icon">🏠</span> Dashboard
        </a>
        <a href="<?= BASE_URL ?>/admin/tracking.php" class="<?= $activePage === 'tracking' ? 'active' : '' ?>">
            <span class="icon">🗺️</span> Live Tracking
        </a>

        <div class="sidebar-section-title">Management</div>
        <a href="<?= BASE_URL ?>/admin/parcels.php" class="<?= $activePage === 'parcels' ? 'active' : '' ?>">
            <span class="icon">📦</span> Parcels
        </a>
        <a href="<?= BASE_URL ?>/admin/riders.php" class="<?= $activePage === 'riders' ? 'active' : '' ?>">
            <span class="icon">🏍️</span> Riders
        </a>

        <div class="sidebar-section-title">Insights</div>
        <a href="<?= BASE_URL ?>/admin/reports.php" class="<?= $activePage === 'reports' ? 'active' : '' ?>">
            <span class="icon">📊</span> Reports
        </a>
        <a href="<?= BASE_URL ?>/admin/activity_logs.php" class="<?= $activePage === 'logs' ? 'active' : '' ?>">
            <span class="icon">📝</span> Activity Logs
        </a>
    </nav>
</aside>
