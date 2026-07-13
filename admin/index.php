<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/sidebar.php';
?>
<div class="main-content">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="page-body">
        <div class="stat-grid" id="statGrid">
            <!-- filled by AJAX -->
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Recent Activity</h3>
                <a href="<?= BASE_URL ?>/admin/activity_logs.php" class="btn btn-sm btn-outline">View all logs</a>
            </div>
            <div class="card-body">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>User</th><th>Action</th><th>Details</th><th>When</th></tr>
                        </thead>
                        <tbody id="activityBody">
                            <tr class="empty-row"><td colspan="4">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = '<script>loadDashboardStats();</script>';
require __DIR__ . '/includes/footer.php';
?>
