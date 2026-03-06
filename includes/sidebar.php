<?php
// ============================================================
//  AIRPORTCTF – includes/sidebar.php
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();
$_role     = getRole();
$_username = $_SESSION['username'] ?? 'unknown';
$_name     = $_SESSION['name']     ?? $_username;
$_page     = basename($_SERVER['PHP_SELF']);
?>
<nav class="sidebar">
  <div class="sidebar-logo">
    <span class="logo-icon">✈</span>
    <div class="logo-title">AIRPORT OPERATIONS<br>& ATC SYSTEM</div>
    <div class="logo-sub">SECURE CONTROL INTERFACE</div>
  </div>

  <div class="sidebar-status">
    <div class="status-line"><span class="status-dot dot-green"></span> SYSTEM ONLINE</div>
    <div class="status-line"><span class="status-dot dot-blue"></span> RADAR ACTIVE</div>
    <div class="status-line"><span class="status-dot dot-amber"></span> CTF MODE</div>
  </div>

  <!-- Public links (all roles) -->
  <div class="nav-section-label">OPERATIONS</div>
  <a href="dashboard.php" class="nav-link <?= $_page==='dashboard.php'?'nav-active':'' ?>">
    <span class="nav-icon">📡</span> Flight Dashboard
  </a>

  <!-- Passenger panel -->
  <?php if (in_array($_role, ['passenger','employee','atc','admin'])): ?>
  <a href="passenger_panel.php" class="nav-link <?= $_page==='passenger_panel.php'?'nav-active':'' ?>">
    <span class="nav-icon">🎫</span> Passenger Panel
  </a>
  <?php endif; ?>

  <!-- Employee panel -->
  <?php if (in_array($_role, ['employee','atc','admin'])): ?>
  <div class="nav-section-label">GROUND OPERATIONS</div>
  <a href="employee_panel.php" class="nav-link <?= $_page==='employee_panel.php'?'nav-active':'' ?>">
    <span class="nav-icon">👷</span> Employee Panel
  </a>
  <?php endif; ?>

  <!-- ATC panel -->
  <?php if (in_array($_role, ['atc','admin'])): ?>
  <div class="nav-section-label">AIR TRAFFIC CONTROL</div>
  <a href="atc_panel.php" class="nav-link <?= $_page==='atc_panel.php'?'nav-active':'' ?>">
    <span class="nav-icon">🗼</span> ATC Panel
  </a>
  <?php endif; ?>

  <!-- Admin panel -->
  <?php if ($_role === 'admin'): ?>
  <div class="nav-section-label">ADMINISTRATION</div>
  <a href="admin_panel.php" class="nav-link <?= $_page==='admin_panel.php'?'nav-active':'' ?>">
    <span class="nav-icon">🔴</span> Admin Panel
    <span class="nav-badge">ADMIN</span>
  </a>
  <?php endif; ?>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <strong><?= htmlspecialchars($_name) ?></strong>
      ROLE: <?= strtoupper(htmlspecialchars($_role)) ?>
    </div>
    <a href="logout.php" class="btn-logout">⏏ SIGN OUT</a>
  </div>
</nav>
