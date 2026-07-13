<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle  = 'Live Tracking';
$activePage = 'tracking';

$riders = $db->query(
    "SELECT r.id, u.full_name FROM riders r JOIN users u ON u.id = r.user_id ORDER BY u.full_name"
)->fetchAll();

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/sidebar.php';
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="main-content">
    <?php require __DIR__ . '/includes/header.php'; ?>

    <div class="page-body">
        <div class="card">
            <div class="card-header">
                <h3>Active Riders - Live Map</h3>
                <span class="text-muted" id="mapUpdatedAt">Updating...</span>
            </div>
            <div class="card-body">
                <div id="liveMap"></div>
                <div class="map-legend">
                    <span><span class="legend-dot" style="background:#16a34a"></span> Online</span>
                    <span><span class="legend-dot" style="background:#64748b"></span> Offline / stale</span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Route History Replay</h3>
                <div class="table-toolbar">
                    <select class="filter-select" id="routeRiderSelect">
                        <option value="">-- Select Rider --</option>
                        <?php foreach ($riders as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= e($r['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" class="filter-select" id="routeDate" value="<?= date('Y-m-d') ?>">
                    <button class="btn btn-sm btn-primary" onclick="loadRouteHistory()">View Route</button>
                </div>
            </div>
            <div class="card-body">
                <div id="routeMap"></div>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>'
    . '<script src="' . BASE_URL . '/assets/js/tracking_map.js"></script>';

require __DIR__ . '/includes/footer.php';
?>
