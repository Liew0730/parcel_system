<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('rider');

$pageTitle  = 'My Deliveries';
$activePage = 'dashboard';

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
                <h3>Assigned Parcels</h3>
                <select class="filter-select" id="statusFilter" onchange="loadMyParcels(this.value)">
                    <option value="">All Active</option>
                    <option value="pending">Pending</option>
                    <option value="out_for_delivery">Out for Delivery</option>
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

<!-- Update Status Modal -->
<div class="modal-overlay" id="updateStatusModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Update Status - <span id="updateParcelLabel"></span></h3>
            <button class="modal-close" onclick="closeModal('updateStatusModal')">&times;</button>
        </div>
        <form onsubmit="submitStatusUpdate(event)">
            <input type="hidden" name="parcel_id" id="updateParcelId">
            <div class="modal-body">
                <div class="form-group">
                    <label>New Status *</label>
                    <select name="status" id="updateStatusSelect" required>
                        <option value="out_for_delivery">Out for Delivery</option>
                        <option value="delivered">Delivered</option>
                        <option value="failed">Failed Delivery</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" id="updateRemarks" rows="3" placeholder="e.g. Left with security guard, customer unavailable, etc."></textarea>
                </div>
                <p class="text-muted">Note: a proof photo must be uploaded before you can mark a parcel as Delivered or Failed.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('updateStatusModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Camera / Photo Upload Modal -->
<div class="modal-overlay" id="cameraModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Upload Delivery Proof</h3>
            <button class="modal-close" onclick="stopCamera(); closeModal('cameraModal')">&times;</button>
        </div>
        <div class="modal-body camera-box">
            <input type="hidden" id="cameraParcelId">
            <video id="cameraVideo" autoplay playsinline></video>
            <img id="capturedPreview" style="display:none;">
            <input type="file" id="fallbackFileInput" accept="image/*" capture="environment" style="display:none; margin-top:10px;">
            <div class="camera-actions">
                <button class="btn btn-primary" id="captureBtn" onclick="capturePhoto()">📷 Capture</button>
                <button class="btn btn-outline" id="retakeBtn" style="display:none;" onclick="retakePhoto()">Retake</button>
                <button class="btn btn-success" id="uploadPhotoBtn" style="display:none;" onclick="uploadCapturedPhoto()">Upload Photo</button>
            </div>
        </div>
    </div>
</div>

<!-- Parcel Detail Modal (read-only, delivered/failed items) -->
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
$extraScripts = '<script>loadMyParcels();</script>';
require __DIR__ . '/includes/footer.php';
?>
