<header class="topbar">
    <div class="d-flex" style="align-items:center; gap:14px;">
        <button class="menu-toggle" id="menuToggle">☰</button>
        <div class="topbar-title"><?= e($pageTitle ?? 'Dashboard') ?></div>
    </div>

    <div class="topbar-right">
        <div class="user-chip">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name'] ?? 'A', 0, 1)) ?></div>
            <div>
                <div class="user-chip-name"><?= e($_SESSION['full_name'] ?? '') ?></div>
                <div class="user-chip-role">Administrator</div>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/api/logout.php" class="btn btn-outline btn-sm">Logout</a>
    </div>
</header>
