<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle  = 'Parcels';
$activePage = 'parcels';

// Riders list for the assign / create dropdowns
$riders = $db->query(
    "SELECT r.id, u.full_name FROM riders r JOIN users u ON u.id = r.user_id ORDER BY u.full_name"
)->fetchAll();

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/sidebar.php';
?>
<div class="main-content">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="page-body">
        <div class="card">
            <div class="card-header">
                <h3>All Parcels</h3>
                <div class="table-toolbar">
                    <input type="text" class="search-input" id="parcelSearch" placeholder="Search tracking no, receiver, sender...">
                    <select class="filter-select" id="parcelStatusFilter">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="out_for_delivery">Out for Delivery</option>
                        <option value="delivered">Delivered</option>
                        <option value="failed">Failed Delivery</option>
                    </select>
                    <button class="btn btn-primary btn-sm" onclick="openModal('createParcelModal')">+ New Parcel</button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tracking No</th><th>Receiver</th><th>Delivery Address</th>
                                <th>Rider</th><th>Status</th><th>Created</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="parcelsBody">
                            <tr class="empty-row"><td colspan="7">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create Parcel Modal -->
<div class="modal-overlay" id="createParcelModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Create New Parcel</h3>
            <button class="modal-close" onclick="closeModal('createParcelModal')">&times;</button>
        </div>
        <form onsubmit="submitCreateParcel(event)">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Sender Name *</label><input type="text" name="sender_name" required></div>
                    <div class="form-group"><label>Sender Phone</label><input type="text" name="sender_phone"></div>
                </div>
                <div class="form-group"><label>Pickup Address *</label><input type="text" name="pickup_address" required></div>
                <div class="form-row">
                    <div class="form-group"><label>Receiver Name *</label><input type="text" name="receiver_name" required></div>
                    <div class="form-group"><label>Receiver Phone *</label><input type="text" name="receiver_phone" required></div>
                </div>
                <div class="form-group"><label>Delivery Address *</label><input type="text" name="delivery_address" required></div>
                <div class="form-row">
                    <div class="form-group"><label>Weight (kg)</label><input type="number" step="0.01" name="parcel_weight_kg"></div>
                    <div class="form-group">
                        <label>Assign Rider</label>
                        <select name="rider_id">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($riders as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= e($r['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>Description</label><textarea name="parcel_description" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createParcelModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Parcel</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Parcel Modal -->
<div class="modal-overlay" id="editParcelModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Edit Parcel</h3>
            <button class="modal-close" onclick="closeModal('editParcelModal')">&times;</button>
        </div>
        <form id="editParcelForm" onsubmit="submitEditParcel(event)">
            <input type="hidden" name="parcel_id">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Sender Name *</label><input type="text" name="sender_name" required></div>
                    <div class="form-group"><label>Sender Phone</label><input type="text" name="sender_phone"></div>
                </div>
                <div class="form-group"><label>Pickup Address *</label><input type="text" name="pickup_address" required></div>
                <div class="form-row">
                    <div class="form-group"><label>Receiver Name *</label><input type="text" name="receiver_name" required></div>
                    <div class="form-group"><label>Receiver Phone *</label><input type="text" name="receiver_phone" required></div>
                </div>
                <div class="form-group"><label>Delivery Address *</label><input type="text" name="delivery_address" required></div>
                <div class="form-group"><label>Weight (kg)</label><input type="number" step="0.01" name="parcel_weight_kg"></div>
                <div class="form-group"><label>Description</label><textarea name="parcel_description" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editParcelModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Assign Rider Modal -->
<div class="modal-overlay" id="assignRiderModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Assign Rider - <span id="assignParcelLabel"></span></h3>
            <button class="modal-close" onclick="closeModal('assignRiderModal')">&times;</button>
        </div>
        <form onsubmit="submitAssignRider(event)">
            <input type="hidden" name="parcel_id" id="assignParcelId">
            <div class="modal-body">
                <div class="form-group">
                    <label>Select Rider *</label>
                    <select name="rider_id" required>
                        <option value="">-- Choose Rider --</option>
                        <?php foreach ($riders as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= e($r['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('assignRiderModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Assign</button>
            </div>
        </form>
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
$extraScripts = <<<HTML
<script>
    loadParcels();
    document.getElementById('parcelSearch').addEventListener('input', debounce(function () {
        loadParcels(this.value, document.getElementById('parcelStatusFilter').value);
    }));
    document.getElementById('parcelStatusFilter').addEventListener('change', function () {
        loadParcels(document.getElementById('parcelSearch').value, this.value);
    });
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
