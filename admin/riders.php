<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle  = 'Riders';
$activePage = 'riders';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/sidebar.php';
?>
<div class="main-content">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="page-body">
        <div class="card">
            <div class="card-header">
                <h3>All Riders</h3>
                <div class="table-toolbar">
                    <input type="text" class="search-input" id="riderSearch" placeholder="Search by name, email, phone, plate...">
                    <select class="filter-select" id="riderStatusFilter">
                        <option value="">All Status</option>
                        <option value="online">Online</option>
                        <option value="offline">Offline</option>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th><th>Contact</th><th>Vehicle</th><th>Status</th>
                                <th>Active Parcels</th><th>Completed</th><th>Last Seen</th>
                            </tr>
                        </thead>
                        <tbody id="ridersBody">
                            <tr class="empty-row"><td colspan="7">Loading...</td></tr>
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
    loadRiders();
    document.getElementById('riderSearch').addEventListener('input', debounce(function () {
        loadRiders(this.value, document.getElementById('riderStatusFilter').value);
    }));
    document.getElementById('riderStatusFilter').addEventListener('change', function () {
        loadRiders(document.getElementById('riderSearch').value, this.value);
    });
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
