<?php
session_start();
date_default_timezone_set('Asia/Manila');

define('DB_HOST', 'localhost');
define('DB_NAME', 'bestlink_lost_found');
define('DB_USER', 'root');
define('DB_PASS', '');
define('SITE_NAME', 'Bestlink Lost & Found Portal');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('BASE_URL', '');
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . htmlspecialchars($e->getMessage()) . "<br>Import <b>database.sql</b> via phpMyAdmin, then check the DB_HOST/DB_NAME/DB_USER/DB_PASS settings in config.php.");
}
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/functions.php';
