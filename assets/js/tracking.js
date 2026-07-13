/**
 * tracking.js
 * Handles the rider's online/offline toggle and periodic GPS pings.
 * Uses the browser Geolocation API - watchPosition + a send interval,
 * so we always transmit the freshest coordinate we have.
 */

const RiderTracker = (() => {
    let watchId = null;
    let sendTimer = null;
    let lastPosition = null;
    let isOnline = false;

    const UPDATE_INTERVAL_MS = (window.LOCATION_UPDATE_INTERVAL || 15) * 1000;

    function start() {
        if (!navigator.geolocation) {
            showToast('Geolocation is not supported on this device.', 'error');
            return;
        }

        isOnline = true;

        // Keep watching position continuously in the background
        watchId = navigator.geolocation.watchPosition(
            (pos) => { lastPosition = pos; },
            (err) => { console.error('Geolocation error:', err.message); },
            { enableHighAccuracy: true, maximumAge: 10000, timeout: 20000 }
        );

        // Push the latest known position to the server on a fixed interval
        sendTimer = setInterval(sendCurrentLocation, UPDATE_INTERVAL_MS);

        // Send one immediately so the map updates without delay
        navigator.geolocation.getCurrentPosition(
            (pos) => { lastPosition = pos; sendLocation(pos); },
            (err) => console.error('Geolocation error:', err.message),
            { enableHighAccuracy: true }
        );
    }

    function stop() {
        isOnline = false;
        if (watchId !== null) navigator.geolocation.clearWatch(watchId);
        if (sendTimer !== null) clearInterval(sendTimer);
        watchId = null;
        sendTimer = null;
    }

    function sendCurrentLocation() {
        if (lastPosition) sendLocation(lastPosition);
    }

    function sendLocation(position) {
        const payload = new FormData();
        payload.append('latitude', position.coords.latitude);
        payload.append('longitude', position.coords.longitude);
        payload.append('accuracy', position.coords.accuracy || '');

        apiRequest('api/update_location.php', { method: 'POST', body: payload })
            .then((res) => {
                if (!res.success) console.warn('Location update failed:', res.message);
                document.dispatchEvent(new CustomEvent('locationSent', { detail: position.coords }));
            })
            .catch((err) => console.error('Location update error:', err));
    }

    return { start, stop, isRunning: () => isOnline };
})();
