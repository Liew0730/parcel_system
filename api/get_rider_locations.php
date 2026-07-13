<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('admin');

// Route history mode: ?rider_id=X&date=YYYY-MM-DD
if (!empty($_GET['rider_id'])) {
    $riderId = (int) $_GET['rider_id'];
    $date    = clean_input($_GET['date'] ?? date('Y-m-d'));

    $stmt = $db->prepare(
        'SELECT latitude, longitude, accuracy, recorded_at
         FROM rider_locations
         WHERE rider_id = :rider_id AND DATE(recorded_at) = :date
         ORDER BY recorded_at ASC'
    );
    $stmt->execute([':rider_id' => $riderId, ':date' => $date]);
    $route = $stmt->fetchAll();

    json_response(true, '', ['route' => $route]);
}

// Default mode: latest known position of every rider (for the live map)
$sql = "SELECT r.id AS rider_id, u.full_name, r.availability_status, r.last_seen_at,
               rl.latitude, rl.longitude, rl.recorded_at
        FROM riders r
        JOIN users u ON u.id = r.user_id
        LEFT JOIN (
            SELECT rl1.*
            FROM rider_locations rl1
            INNER JOIN (
                SELECT rider_id, MAX(recorded_at) AS max_time
                FROM rider_locations
                GROUP BY rider_id
            ) latest ON latest.rider_id = rl1.rider_id AND latest.max_time = rl1.recorded_at
        ) rl ON rl.rider_id = r.id
        WHERE rl.latitude IS NOT NULL
        ORDER BY r.availability_status = 'online' DESC";

$locations = $db->query($sql)->fetchAll();

json_response(true, '', ['locations' => $locations]);
