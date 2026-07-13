/**
 * rider.js - all AJAX-driven behaviour for the rider dashboard.
 */

const base = () => window.APP_BASE_URL || '';
let cameraStream = null;
let capturedPhotoBlob = null;

// ================== ONLINE / OFFLINE TOGGLE ==================
document.addEventListener('DOMContentLoaded', () => {
    if (window.RIDER_INITIAL_STATUS === 'online') {
        RiderTracker.start();
    }
});

function toggleRiderStatus() {
    const btn = document.getElementById('statusToggle');
    const label = document.getElementById('statusLabel');
    const goingOnline = !btn.classList.contains('online');
    const newStatus = goingOnline ? 'online' : 'offline';

    const payload = new FormData();
    payload.append('status', newStatus);

    apiRequest(`${base()}/api/toggle_status.php`, { method: 'POST', body: payload }).then((res) => {
        if (!res.success) return showToast(res.message, 'error');

        btn.classList.toggle('online', goingOnline);
        btn.classList.toggle('offline', !goingOnline);
        label.textContent = goingOnline ? 'Online' : 'Offline';

        if (goingOnline) {
            RiderTracker.start();
            showToast('You are now online. Location sharing started.', 'success');
        } else {
            RiderTracker.stop();
            showToast('You are now offline.', 'success');
        }
    });
}

// ================== PARCEL LIST ==================
function loadMyParcels(status = '') {
    const params = new URLSearchParams({ status });
    apiRequest(`${base()}/api/get_parcels.php?${params}`).then((res) => {
        if (!res.success) return showToast(res.message, 'error');

        const container = document.getElementById('parcelList');
        if (res.data.parcels.length === 0) {
            container.innerHTML = `<p class="text-muted text-center">No parcels found.</p>`;
            return;
        }

        container.innerHTML = res.data.parcels.map(p => `
            <div class="parcel-card">
                <div class="parcel-card-top">
                    <div class="parcel-tracking">${escapeHtml(p.tracking_number)}</div>
                    <span class="badge ${badgeClass(p.status)}">${statusLabel(p.status)}</span>
                </div>
                <div class="parcel-meta"><strong>Receiver:</strong> ${escapeHtml(p.receiver_name)} (${escapeHtml(p.receiver_phone)})</div>
                <div class="parcel-meta"><strong>Address:</strong> ${escapeHtml(p.delivery_address)}</div>
                ${p.parcel_description ? `<div class="parcel-meta"><strong>Note:</strong> ${escapeHtml(p.parcel_description)}</div>` : ''}
                <div class="parcel-card-actions">
                    ${p.status !== 'delivered' && p.status !== 'failed' ? `
                        <button class="btn btn-sm btn-primary" onclick="openUpdateModal(${p.id}, '${escapeHtml(p.tracking_number)}', '${p.status}')">Update Status</button>
                        <button class="btn btn-sm btn-outline" onclick="openCameraModal(${p.id})">Upload Proof</button>
                    ` : `<button class="btn btn-sm btn-outline" onclick="viewParcelDetail(${p.id})">View Details</button>`}
                </div>
            </div>
        `).join('');
    });
}

// ================== STATUS UPDATE MODAL ==================
function openUpdateModal(parcelId, trackingNumber, currentStatus) {
    document.getElementById('updateParcelId').value = parcelId;
    document.getElementById('updateParcelLabel').textContent = trackingNumber;
    document.getElementById('updateStatusSelect').value = currentStatus === 'pending' ? 'out_for_delivery' : currentStatus;
    document.getElementById('updateRemarks').value = '';
    openModal('updateStatusModal');
}

function submitStatusUpdate(event) {
    event.preventDefault();
    const payload = new FormData(event.target);

    apiRequest(`${base()}/api/update_parcel_status.php`, { method: 'POST', body: payload }).then((res) => {
        showToast(res.message, res.success ? 'success' : 'error');
        if (res.success) {
            closeModal('updateStatusModal');
            loadMyParcels();
        }
    });
}

// ================== CAMERA CAPTURE / PHOTO UPLOAD ==================
function openCameraModal(parcelId) {
    document.getElementById('cameraParcelId').value = parcelId;
    document.getElementById('capturedPreview').style.display = 'none';
    document.getElementById('cameraVideo').style.display = 'block';
    document.getElementById('captureBtn').style.display = 'inline-flex';
    document.getElementById('retakeBtn').style.display = 'none';
    document.getElementById('uploadPhotoBtn').style.display = 'none';
    capturedPhotoBlob = null;

    openModal('cameraModal');

    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
        .then((stream) => {
            cameraStream = stream;
            document.getElementById('cameraVideo').srcObject = stream;
        })
        .catch(() => {
            showToast('Could not access camera. You can still choose a photo from your gallery.', 'error');
            document.getElementById('fallbackFileInput').style.display = 'block';
        });
}

function capturePhoto() {
    const video = document.getElementById('cameraVideo');
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);

    canvas.toBlob((blob) => {
        capturedPhotoBlob = blob;
        const preview = document.getElementById('capturedPreview');
        preview.src = URL.createObjectURL(blob);
        preview.style.display = 'block';
        video.style.display = 'none';

        document.getElementById('captureBtn').style.display = 'none';
        document.getElementById('retakeBtn').style.display = 'inline-flex';
        document.getElementById('uploadPhotoBtn').style.display = 'inline-flex';
    }, 'image/jpeg', 0.9);
}

function retakePhoto() {
    document.getElementById('cameraVideo').style.display = 'block';
    document.getElementById('capturedPreview').style.display = 'none';
    document.getElementById('captureBtn').style.display = 'inline-flex';
    document.getElementById('retakeBtn').style.display = 'none';
    document.getElementById('uploadPhotoBtn').style.display = 'none';
    capturedPhotoBlob = null;
}

function uploadCapturedPhoto() {
    const parcelId = document.getElementById('cameraParcelId').value;
    const fallbackInput = document.getElementById('fallbackFileInput');
    const payload = new FormData();
    payload.append('parcel_id', parcelId);

    if (capturedPhotoBlob) {
        payload.append('photo', capturedPhotoBlob, 'proof.jpg');
    } else if (fallbackInput.files.length > 0) {
        payload.append('photo', fallbackInput.files[0]);
    } else {
        showToast('Please capture or select a photo first.', 'error');
        return;
    }

    apiRequest(`${base()}/api/upload_proof.php`, { method: 'POST', body: payload }).then((res) => {
        showToast(res.message, res.success ? 'success' : 'error');
        if (res.success) {
            stopCamera();
            closeModal('cameraModal');
            loadMyParcels();
        }
    });
}

function stopCamera() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
        cameraStream = null;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('cameraModal')?.addEventListener('click', (e) => {
        if (e.target.id === 'cameraModal') stopCamera();
    });
});

// ================== PARCEL DETAIL VIEW (history read-only) ==================
function viewParcelDetail(parcelId) {
    apiRequest(`${base()}/api/get_parcel_detail.php?parcel_id=${parcelId}`).then((res) => {
        if (!res.success) return showToast(res.message, 'error');
        const { parcel, history, photos } = res.data;

        document.getElementById('parcelDetailBody').innerHTML = `
            <p><strong>Tracking No:</strong> ${escapeHtml(parcel.tracking_number)}</p>
            <p><strong>Status:</strong> <span class="badge ${badgeClass(parcel.status)}">${statusLabel(parcel.status)}</span></p>
            <p><strong>Receiver:</strong> ${escapeHtml(parcel.receiver_name)} (${escapeHtml(parcel.receiver_phone)})</p>
            <p><strong>Delivery Address:</strong> ${escapeHtml(parcel.delivery_address)}</p>
            <p><strong>Remarks:</strong> ${escapeHtml(parcel.remarks || '-')}</p>
            <h4 class="mt-10">Proof Photos</h4>
            <div class="d-flex gap-8 flex-wrap mt-10">
                ${photos.length ? photos.map(ph => `<img src="${ph.url}" style="width:110px;height:110px;object-fit:cover;border-radius:8px;">`).join('') : '<span class="text-muted">No photos uploaded.</span>'}
            </div>
            <h4 class="mt-10">Status History</h4>
            <table class="data-table mt-10">
                <tbody>
                    ${history.map(h => `<tr><td>${statusLabel(h.new_status)}</td><td class="text-muted">${escapeHtml(h.changed_at)}</td></tr>`).join('')}
                </tbody>
            </table>
        `;
        openModal('parcelDetailModal');
    });
}

// ================== PROFILE ==================
function submitProfileUpdate(event) {
    event.preventDefault();
    const payload = new FormData(event.target);

    apiRequest(`${base()}/api/update_profile.php`, { method: 'POST', body: payload }).then((res) => {
        showToast(res.message, res.success ? 'success' : 'error');
        if (res.success) {
            setTimeout(() => window.location.reload(), 1000);
        }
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
