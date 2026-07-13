<?php
/**
 * Bootstrap - included at the top of every page and API endpoint.
 * Order matters: config (session) -> db -> helpers -> auth -> csrf
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';

$db = Database::getConnection();
