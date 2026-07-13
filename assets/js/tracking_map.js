/**
 * tracking_map.js - Leaflet-based live map + route history replay for admin.
 */

let liveMap, routeMap;
let riderMarkers = {};
let liveMapInterval;
let userLocation = null;
let userLocationMarker = null;

const DEFAULT_CENTER = [3.1390, 101.6869];

function setUserLocation(lat, lng) {
    userLocation = [lat, lng];

    if (!userLocationMarker) {
        userLocationMarker = L.circleMarker(userLocation, {
            radius: 8,
            color: '#2563eb',
            fillColor: '#3b82f6',
            fillOpacity: 0.85,
        }).addTo(liveMap);
    } else {
        userLocationMarker.setLatLng(userLocation);
    }

    liveMap.setView(userLocation, 15);
    routeMap.setView(userLocation, 15);
}

function tryLocateUser() {
    if (!navigator.geolocation) return;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            setUserLocation(position.coords.latitude, position.coords.longitude);
        },
        () => {
            console.warn('Geolocation was not available or denied; using default map center.');
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
    );
}

document.addEventListener('DOMContentLoaded', () => {
    liveMap = L.map('liveMap').setView(DEFAULT_CENTER, 12); // default center, will auto-fit once data loads
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(liveMap);

    routeMap = L.map('routeMap').setView(DEFAULT_CENTER, 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(routeMap);

    tryLocateUser();
    loadLiveLocations();
    liveMapInterval = setInterval(loadLiveLocations, 15000); // refresh every 15s
});

function loadLiveLocations() {
    apiRequest(`${window.APP_BASE_URL}/api/get_rider_locations.php`).then((res) => {
        if (!res.success) return;

        const bounds = [];

        res.data.locations.forEach((loc) => {
            if (!loc.latitude || !loc.longitude) return;

            const lat = parseFloat(loc.latitude);
            const lng = parseFloat(loc.longitude);
            bounds.push([lat, lng]);

            const isOnline = loc.availability_status === 'online';
            const icon = L.divIcon({
                className: '',
                html: `<div style="width:16px;height:16px;border-radius:50%;background:${isOnline ? '#16a34a' : '#64748b'};border:3px solid white;box-shadow:0 1px 4px rgba(0,0,0,0.4);"></div>`,
                iconSize: [16, 16],
            });

            if (riderMarkers[loc.rider_id]) {
                riderMarkers[loc.rider_id].setLatLng([lat, lng]).setIcon(icon);
            } else {
                riderMarkers[loc.rider_id] = L.marker([lat, lng], { icon }).addTo(liveMap);
            }

            riderMarkers[loc.rider_id].bindPopup(
                `<strong>${escapeHtml(loc.full_name)}</strong><br>Status: ${loc.availability_status}<br>Updated: ${escapeHtml(loc.recorded_at)}`
            );
        });

        if (bounds.length > 0) {
            liveMap.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
        }

        document.getElementById('mapUpdatedAt').textContent = 'Last updated: ' + new Date().toLocaleTimeString();
    });
}

function loadRouteHistory() {
    const riderId = document.getElementById('routeRiderSelect').value;
    const date = document.getElementById('routeDate').value;

    if (!riderId) {
        showToast('Please select a rider first.', 'error');
        return;
    }

    apiRequest(`${window.APP_BASE_URL}/api/get_rider_locations.php?rider_id=${riderId}&date=${date}`).then((res) => {
        if (!res.success) return showToast(res.message, 'error');

        // Clear previous route layers
        routeMap.eachLayer((layer) => {
            if (layer instanceof L.Polyline || layer instanceof L.Marker) routeMap.removeLayer(layer);
        });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(routeMap);

        const points = res.data.route.map(p => [parseFloat(p.latitude), parseFloat(p.longitude)]);

        if (points.length === 0) {
            showToast('No location history found for this rider on this date.', 'error');
            return;
        }

        L.polyline(points, { color: '#1a56db', weight: 4 }).addTo(routeMap);
        L.marker(points[0]).addTo(routeMap).bindPopup('Start').openPopup();
        L.marker(points[points.length - 1]).addTo(routeMap).bindPopup('Latest');

        routeMap.fitBounds(points, { padding: [40, 40] });
    });
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
