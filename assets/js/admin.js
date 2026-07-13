/**
 * admin.js - all AJAX-driven behaviour for the admin panel.
 * Each page only calls the function(s) it needs at the bottom of its HTML.
 */

const base = () => window.APP_BASE_URL || '';

// ================== DASHBOARD ==================
function loadDashboardStats() {
    apiRequest(`${base()}/api/dashboard_stats.php`).then((res) => {
        if (!res.success) return showToast(res.message, 'error');

        const s = res.data.stats;
        const grid = document.getElementById('statGrid');
        grid.innerHTML = `
            ${statCard('🏍️', 'blue', s.total_riders, 'Total Riders')}
            ${statCard('🟢', 'green', s.online_riders, 'Online Riders')}
            ${statCard('⚪', 'red', s.offline_riders, 'Offline Riders')}
            ${statCard('📦', 'purple', s.total_parcels, 'Total Parcels')}
            ${statCard('✅', 'green', s.delivered_parcels, 'Delivered')}
            ${statCard('🕓', 'orange', s.pending_parcels, 'Pending')}
        `;

        const body = document.getElementById('activityBody');
        if (res.data.recent_activity.length === 0) {
            body.innerHTML = `<tr class="empty-row"><td colspan="4">No recent activity.</td></tr>`;
            return;
        }
        body.innerHTML = res.data.recent_activity.map(a => `
            <tr>
                <td>${escapeHtml(a.full_name)}</td>
                <td>${escapeHtml(a.action)}</td>
                <td>${escapeHtml(a.description || '-')}</td>
                <td class="text-muted">${escapeHtml(a.created_at)}</td>
            </tr>
        `).join('');
    });
}

function statCard(icon, color, value, label) {
    return `
        <div class="stat-card">
            <div class="stat-icon ${color}">${icon}</div>
            <div>
                <div class="stat-value">${value}</div>
                <div class="stat-label">${label}</div>
            </div>
        </div>`;
}

// ================== RIDERS ==================
function loadRiders(search = '', status = '') {
    const params = new URLSearchParams({ search, status });
    apiRequest(`${base()}/api/get_riders.php?${params}`).then((res) => {
        if (!res.success) return showToast(res.message, 'error');

        const tbody = document.getElementById('ridersBody');
        if (res.data.riders.length === 0) {
            tbody.innerHTML = `<tr class="empty-row"><td colspan="7">No riders found.</td></tr>`;
            return;
        }

        tbody.innerHTML = res.data.riders.map(r => `
            <tr>
                <td>${escapeHtml(r.full_name)}</td>
                <td>${escapeHtml(r.email)}<br><span class="text-muted">${escapeHtml(r.phone || '-')}</span></td>
                <td>${escapeHtml(r.vehicle_type || '-')} <span class="text-muted">${escapeHtml(r.vehicle_plate_no || '')}</span></td>
                <td><span class="badge ${r.availability_status === 'online' ? 'badge-success' : 'badge-muted'}">${r.availability_status}</span></td>
                <td>${r.active_parcels}</td>
                <td>${r.completed_parcels}</td>
                <td class="text-muted">${r.last_seen_at ? escapeHtml(r.last_seen_at) : 'Never'}</td>
            </tr>
        `).join('');
    });
}

// ================== PARCELS ==================
function loadParcels(search = '', status = '') {
    const params = new URLSearchParams({ search, status });
    apiRequest(`${base()}/api/get_parcels.php?${params}`).then((res) => {
        if (!res.success) return showToast(res.message, 'error');

        const tbody = document.getElementById('parcelsBody');
        if (res.data.parcels.length === 0) {
            tbody.innerHTML = `<tr class="empty-row"><td colspan="7">No parcels found.</td></tr>`;
            return;
        }

        tbody.innerHTML = res.data.parcels.map(p => `
            <tr>
                <td><strong>${escapeHtml(p.tracking_number)}</strong></td>
                <td>${escapeHtml(p.receiver_name)}<br><span class="text-muted">${escapeHtml(p.receiver_phone)}</span></td>
                <td>${escapeHtml(p.delivery_address)}</td>
                <td>${p.rider_name ? escapeHtml(p.rider_name) : '<span class="text-muted">Unassigned</span>'}</td>
                <td><span class="badge ${badgeClass(p.status)}">${statusLabel(p.status)}</span></td>
                <td class="text-muted">${escapeHtml(p.created_at)}</td>
                <td>
                    <div class="d-flex gap-8">
                        <button class="btn btn-sm btn-outline" onclick="openAssignModal(${p.id}, '${escapeHtml(p.tracking_number)}')">Assign</button>
                        <button class="btn btn-sm btn-outline" onclick="viewParcelDetail(${p.id})">View</button>
                        <button class="btn btn-sm btn-outline" onclick="openEditParcelModal(${p.id})">Edit</button>
                        <button class="btn btn-sm btn-danger" onclick="deleteParcel(${p.id})">Delete</button>
                    </div>
                </td>
            </tr>
        `).join('');
    });
}

function deleteParcel(parcelId) {
    if (!confirm('Delete this parcel? This cannot be undone.')) return;

    const payload = new FormData();
    payload.append('parcel_id', parcelId);

    apiRequest(`${base()}/api/parcel_delete.php`, { method: 'POST', body: payload }).then((res) => {
        showToast(res.message, res.success ? 'success' : 'error');
        if (res.success) loadParcels();
    });
}

function submitCreateParcel(event) {
    event.preventDefault();
    const form = event.target;
    const payload = new FormData(form);

    apiRequest(`${base()}/api/parcel_create.php`, { method: 'POST', body: payload }).then((res) => {
        showToast(res.message, res.success ? 'success' : 'error');
        if (res.success) {
            form.reset();
            closeModal('createParcelModal');
            loadParcels();
        }
    });
}

function submitEditParcel(event) {
    event.preventDefault();
    const form = event.target;
    const payload = new FormData(form);

    apiRequest(`${base()}/api/parcel_edit.php`, { method: 'POST', body: payload }).then((res) => {
        showToast(res.message, res.success ? 'success' : 'error');
        if (res.success) {
            closeModal('editParcelModal');
            loadParcels();
        }
    });
}

function openEditParcelModal(parcelId) {
    apiRequest(`${base()}/api/get_parcel_detail.php?parcel_id=${parcelId}`).then((res) => {
        if (!res.success) return showToast(res.message, 'error');
        const p = res.data.parcel;
        const form = document.getElementById('editParcelForm');
        form.parcel_id.value = p.id;
        form.sender_name.value = p.sender_name;
        form.sender_phone.value = p.sender_phone || '';
        form.pickup_address.value = p.pickup_address;
        form.receiver_name.value = p.receiver_name;
        form.receiver_phone.value = p.receiver_phone;
        form.delivery_address.value = p.delivery_address;
        form.parcel_weight_kg.value = p.parcel_weight_kg || '';
        form.parcel_description.value = p.parcel_description || '';
        openModal('editParcelModal');
    });
}

function openAssignModal(parcelId, trackingNumber) {
    document.getElementById('assignParcelId').value = parcelId;
    document.getElementById('assignParcelLabel').textContent = trackingNumber;
    openModal('assignRiderModal');
}

function submitAssignRider(event) {
    event.preventDefault();
    const payload = new FormData(event.target);

    apiRequest(`${base()}/api/assign_parcel.php`, { method: 'POST', body: payload }).then((res) => {
        showToast(res.message, res.success ? 'success' : 'error');
        if (res.success) {
            closeModal('assignRiderModal');
            loadParcels();
        }
    });
}

function viewParcelDetail(parcelId) {
    apiRequest(`${base()}/api/get_parcel_detail.php?parcel_id=${parcelId}`).then((res) => {
        if (!res.success) return showToast(res.message, 'error');
        const { parcel, history, photos } = res.data;

        document.getElementById('parcelDetailBody').innerHTML = `
            <p><strong>Tracking No:</strong> ${escapeHtml(parcel.tracking_number)}</p>
            <p><strong>Status:</strong> <span class="badge ${badgeClass(parcel.status)}">${statusLabel(parcel.status)}</span></p>
            <p><strong>Sender:</strong> ${escapeHtml(parcel.sender_name)} (${escapeHtml(parcel.sender_phone || '-')})</p>
            <p><strong>Pickup:</strong> ${escapeHtml(parcel.pickup_address)}</p>
            <p><strong>Receiver:</strong> ${escapeHtml(parcel.receiver_name)} (${escapeHtml(parcel.receiver_phone)})</p>
            <p><strong>Delivery Address:</strong> ${escapeHtml(parcel.delivery_address)}</p>
            <p><strong>Rider:</strong> ${parcel.rider_name ? escapeHtml(parcel.rider_name) : 'Unassigned'}</p>
            <p><strong>Remarks:</strong> ${escapeHtml(parcel.remarks || '-')}</p>

            <h4 class="mt-10">Proof Photos</h4>
            <div class="d-flex gap-8 flex-wrap mt-10">
                ${photos.length ? photos.map(ph => `<img src="${ph.url}" style="width:110px;height:110px;object-fit:cover;border-radius:8px;">`).join('') : '<span class="text-muted">No photos uploaded yet.</span>'}
            </div>

            <h4 class="mt-10">Status History</h4>
            <table class="data-table mt-10">
                <thead><tr><th>From</th><th>To</th><th>By</th><th>When</th></tr></thead>
                <tbody>
                    ${history.map(h => `<tr><td>${statusLabel(h.old_status || '-')}</td><td>${statusLabel(h.new_status)}</td><td>${escapeHtml(h.changed_by_name)}</td><td>${escapeHtml(h.changed_at)}</td></tr>`).join('')}
                </tbody>
            </table>
        `;
        openModal('parcelDetailModal');
    });
}

// ================== ACTIVITY LOGS ==================
function loadActivityLogs(search = '') {
    apiRequest(`${base()}/api/get_activity_logs.php?search=${encodeURIComponent(search)}`).then((res) => {
        if (!res.success) return showToast(res.message, 'error');
        const tbody = document.getElementById('logsBody');
        if (res.data.logs.length === 0) {
            tbody.innerHTML = `<tr class="empty-row"><td colspan="4">No logs found.</td></tr>`;
            return;
        }
        tbody.innerHTML = res.data.logs.map(l => `
            <tr>
                <td>${escapeHtml(l.full_name)} <span class="text-muted">(${l.role})</span></td>
                <td>${escapeHtml(l.action)}</td>
                <td>${escapeHtml(l.description || '-')}</td>
                <td class="text-muted">${escapeHtml(l.created_at)}</td>
            </tr>
        `).join('');
    });
}

// ================== HELPERS ==================
function statusLabel(status) {
    const labels = { pending: 'Pending', out_for_delivery: 'Out for Delivery', delivered: 'Delivered', failed: 'Failed Delivery' };
    return labels[status] || status;
}
function badgeClass(status) {
    const map = { pending: 'badge-warning', out_for_delivery: 'badge-info', delivered: 'badge-success', failed: 'badge-danger' };
    return map[status] || 'badge-muted';
}
function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
