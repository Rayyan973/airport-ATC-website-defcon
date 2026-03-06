<?php
// ============================================================
//  Database Configuration
//  AIRPORTCTF – config/database.php
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'airport_db');

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die('<div style="color:#ff4444;font-family:monospace;padding:20px;">
        [SYSTEM ERROR] Database connection failed: ' . mysqli_connect_error() . '
        <br>Ensure XAMPP MySQL is running and run config/setup.sql first.
    </div>');
}

mysqli_set_charset($conn, 'utf8');
