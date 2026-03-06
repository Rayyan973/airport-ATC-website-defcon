<?php
// ============================================================
//  AIRPORTCTF – pages/logout.php
// ============================================================
require_once '../includes/auth.php';
logout();
header('Location: login.php?msg=logged_out');
exit;
