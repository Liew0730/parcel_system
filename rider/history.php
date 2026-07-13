<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('rider');

$pageTitle  = 'Delivery History';
$activePage = 'history';

$statusStmt = $db->prepare('SELECT availability_status FROM riders WHERE id = :id');
$statusStmt->execute([':id' => $_SESSION['rider_id']]);
$riderStatus = $statusStmt->fetch()['availability_status'] ?? 'offline';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/sidebar.php';
?>
<div class="main-content">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="page-body">
        <div class="card">
            <div class="card-header">
                <h3>Completed Deliveries</h3>
                <select class="filter-select" id="statusFilter" onchange="loadMyParcels(this.value)">
                    <option value="delivered">Delivered</option>
                    <option value="failed">Failed Delivery</option>
                </select>
            </div>
            <div class="card-body">
                <div class="parcel-list" id="parcelList">
                    <p class="text-muted text-center">Loading...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Parcel Detail Modal -->
<div class="modal-overlay" id="parcelDetailModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Parcel Details</h3>
            <button class="modal-close" onclick="closeModal('parcelDetailModal')">&times;</button>
        </div>
        <div class="modal-body" id="parcelDetailBody">Loading...</div>
    </div>
</div>

<?php
$extraScripts = '<script>loadMyParcels("delivered");</script>';
require __DIR__ . '/includes/footer.php';
?>
