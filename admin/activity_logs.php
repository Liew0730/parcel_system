<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle  = 'Activity Logs';
$activePage = 'logs';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/sidebar.php';
?>
<div class="main-content">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="page-body">
        <div class="card">
            <div class="card-header">
                <h3>System Activity Logs</h3>
                <input type="text" class="search-input" id="logSearch" placeholder="Search user, action, description...">
            </div>
            <div class="card-body">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>User</th><th>Action</th><th>Description</th><th>When</th></tr>
                        </thead>
                        <tbody id="logsBody">
                            <tr class="empty-row"><td colspan="4">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<HTML
<script>
    loadActivityLogs();
    document.getElementById('logSearch').addEventListener('input', debounce(function () {
        loadActivityLogs(this.value);
    }));
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
