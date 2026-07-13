<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role_ajax('admin');

$stats = [];

$stats['total_riders']   = (int) $db->query('SELECT COUNT(*) c FROM riders')->fetch()['c'];
$stats['online_riders']  = (int) $db->query("SELECT COUNT(*) c FROM riders WHERE availability_status = 'online'")->fetch()['c'];
$stats['offline_riders'] = $stats['total_riders'] - $stats['online_riders'];

$stats['total_parcels']     = (int) $db->query('SELECT COUNT(*) c FROM parcels')->fetch()['c'];
$stats['delivered_parcels'] = (int) $db->query("SELECT COUNT(*) c FROM parcels WHERE status = 'delivered'")->fetch()['c'];
$stats['pending_parcels']   = (int) $db->query("SELECT COUNT(*) c FROM parcels WHERE status = 'pending'")->fetch()['c'];
$stats['out_for_delivery']  = (int) $db->query("SELECT COUNT(*) c FROM parcels WHERE status = 'out_for_delivery'")->fetch()['c'];
$stats['failed_parcels']    = (int) $db->query("SELECT COUNT(*) c FROM parcels WHERE status = 'failed'")->fetch()['c'];

// Recent activity feed
$recent = $db->query(
    "SELECT al.action, al.description, al.created_at, u.full_name
     FROM activity_logs al
     JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC LIMIT 10"
)->fetchAll();

json_response(true, '', ['stats' => $stats, 'recent_activity' => $recent]);
