<?php
// $riderStatus should be set by the including page ('online' or 'offline')
$riderStatus = $riderStatus ?? 'offline';
?>
<header class="topbar">
    <div class="d-flex" style="align-items:center; gap:14px;">
        <button class="menu-toggle" id="menuToggle">☰</button>
        <div class="topbar-title"><?= e($pageTitle ?? 'Dashboard') ?></div>
    </div>

    <div class="topbar-right">
        <button class="status-toggle <?= $riderStatus ?>" id="statusToggle" onclick="toggleRiderStatus()">
            <span class="status-dot"></span>
            <span id="statusLabel"><?= $riderStatus === 'online' ? 'Online' : 'Offline' ?></span>
        </button>

        <div class="user-chip">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name'] ?? 'R', 0, 1)) ?></div>
            <div>
                <div class="user-chip-name"><?= e($_SESSION['full_name'] ?? '') ?></div>
                <div class="user-chip-role">Delivery Rider</div>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/api/logout.php" class="btn btn-outline btn-sm">Logout</a>
    </div>
</header>
