<?php
// ============================================================
//  AIRPORTCTF – includes/topbar.php
// ============================================================
$_page_titles = [
    'dashboard.php'       => 'FLIGHT OPERATIONS CENTER',
    'passenger_panel.php' => 'PASSENGER SERVICES',
    'employee_panel.php'  => 'EMPLOYEE — GROUND OPERATIONS',
    'atc_panel.php'       => 'AIR TRAFFIC CONTROL TOWER',
    'admin_panel.php'     => 'ADMINISTRATOR PANEL',
];
$_ptitle = $_page_titles[basename($_SERVER['PHP_SELF'])] ?? 'ATC SYSTEM';
?>
<div class="topbar">
  <span class="topbar-title"><?= $_ptitle ?></span>
  <div class="topbar-right">
    <span>ROLE: <strong style="color:var(--accent-blue);"><?= strtoupper(getRole()) ?></strong></span>
    <span class="clock" id="utc-clock">--:--:-- UTC</span>
  </div>
</div>
