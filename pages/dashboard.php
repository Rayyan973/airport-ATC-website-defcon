<?php
// ============================================================
//  AIRPORTCTF – pages/dashboard.php
//  Public-facing flight operations dashboard
// ============================================================
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin('../pages/login.php');

$role          = getRole();
$flights       = getFlights($conn);
$runways       = getRunways($conn);
$airportStatus = getAirportStatus($conn);
$totalFlights  = countFlightsToday($conn);
$delayedCount  = countDelayed($conn);
$inFlightCount = countInFlight($conn);

$username = $_SESSION['username'] ?? 'unknown';
$name     = $_SESSION['name']     ?? $username;

$error   = $_GET['error']   ?? '';
$message = $_GET['message'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Flight Operations Dashboard — ATC System</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="wrapper">

  <!-- ── SIDEBAR ── -->
  <?php include '../includes/sidebar.php'; ?>

  <!-- ── MAIN ── -->
  <div class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div class="page-body">

      <?php if ($airportStatus['is_shutdown']): ?>
      <div class="alert alert-error" style="font-size:1rem;padding:14px 18px;margin-bottom:20px;">
        ⛔ <strong style="font-family:var(--font-head);letter-spacing:0.1em;">AIRPORT SHUTDOWN IN EFFECT</strong>
        &nbsp;— All operations suspended by
        <code><?= htmlspecialchars($airportStatus['shutdown_by'] ?? 'UNKNOWN') ?></code>
      </div>
      <?php endif; ?>

      <?php if ($error === 'unauthorized'): ?>
      <div class="alert alert-error">⚠ Access denied. Insufficient privileges.</div>
      <?php endif; ?>

      <?php if ($message): ?>
      <div class="alert alert-success">✔ <?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <!-- Page header -->
      <div class="page-header">
        <div>
          <h1>FLIGHT OPERATIONS CENTER</h1>
          <div class="page-subtitle">REAL-TIME AIRPORT STATUS OVERVIEW</div>
        </div>
        <button onclick="openObjectives()" class="btn btn-amber">
          🎯 MISSION OBJECTIVES
        </button>
      </div>

      <!-- Stat cards -->
      <div class="stat-grid">
        <div class="stat-card card-cyan">
          <div class="stat-label">TOTAL FLIGHTS TODAY</div>
          <div class="stat-value"><?= $totalFlights ?></div>
          <div class="stat-sub">ALL SCHEDULED OPERATIONS</div>
        </div>
        <div class="stat-card card-amber">
          <div class="stat-label">DELAYED</div>
          <div class="stat-value"><?= $delayedCount ?></div>
          <div class="stat-sub">AWAITING DEPARTURE</div>
        </div>
        <div class="stat-card card-green">
          <div class="stat-label">ACTIVE IN SKY</div>
          <div class="stat-value"><?= $inFlightCount ?></div>
          <div class="stat-sub">AIRBORNE AIRCRAFT</div>
        </div>
        <div class="stat-card <?= $airportStatus['is_shutdown'] ? 'card-red' : '' ?>">
          <div class="stat-label">AIRPORT STATUS</div>
          <div class="stat-value" style="font-size:1.3rem;<?= $airportStatus['is_shutdown'] ? 'color:var(--accent-red)' : 'color:var(--accent-green)' ?>">
            <?= $airportStatus['is_shutdown'] ? 'SHUTDOWN' : 'OPERATIONAL' ?>
          </div>
          <div class="stat-sub"><?= date('d M Y — Hi') . ' UTC' ?></div>
        </div>
      </div>

      <!-- Flight board -->
      <div class="data-table-wrap">
        <div class="data-table-header">
          <span class="data-table-title">✈ DEPARTURE / ARRIVAL BOARD</span>
          <span id="refresh-indicator" style="font-family:var(--font-mono);font-size:0.62rem;color:var(--text-dim);">LIVE</span>
        </div>
        <table>
          <thead>
            <tr>
              <th>FLIGHT</th>
              <th>ORIGIN</th>
              <th>DESTINATION</th>
              <th>STATUS</th>
              <th>GATE</th>
              <th>ALTITUDE (ft)</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($flights)): ?>
            <tr><td colspan="6" class="no-data">No flight data available</td></tr>
            <?php else: ?>
            <?php foreach ($flights as $f): ?>
            <tr>
              <td class="mono-cell"><?= htmlspecialchars($f['Flight_ID']) ?></td>
              <td><?= htmlspecialchars($f['Origin']) ?></td>
              <td><?= htmlspecialchars($f['Destination']) ?></td>
              <td>
                <span class="badge <?= statusBadgeClass($f['Status']) ?>">
                  <?= htmlspecialchars($f['Status']) ?>
                </span>
              </td>
              <td class="mono-cell"><?= htmlspecialchars($f['Gate']) ?></td>
              <td class="mono-cell">
                <?= $f['Altitude'] > 0 ? number_format($f['Altitude']) : '—' ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Runway Status -->
      <div class="data-table-wrap">
        <div class="data-table-header">
          <span class="data-table-title">🛬 RUNWAY STATUS</span>
        </div>
        <div style="padding:16px;">
          <div class="runway-grid">
            <?php foreach ($runways as $r): ?>
            <div class="runway-card">
              <div class="runway-name"><?= htmlspecialchars($r['Runway_Name']) ?></div>
              <div class="runway-status-label
                <?php
                  switch($r['Status']) {
                    case 'Active':      echo 'status-active';      break;
                    case 'Maintenance': echo 'status-maintenance';  break;
                    default:            echo 'status-closed';       break;
                  }
                ?>">
                ● <?= htmlspecialchars($r['Status']) ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    </div><!-- /.page-body -->
  </div><!-- /.main-content -->
</div><!-- /.wrapper -->

<!-- ── OBJECTIVES MODAL ── -->
<div id="obj-modal" class="modal-overlay" style="display:none;">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title">🎯 ATTACK OBJECTIVES</span>
      <button class="modal-close" onclick="closeObjectives()">✕</button>
    </div>
    <div class="modal-body">

      <div style="font-family:var(--font-mono);font-size:0.7rem;color:var(--text-dim);margin-bottom:16px;">
        Compromise this airport's systems. Each objective awards points to your team upon success.
        Flags are in the format <code style="color:var(--accent-green);">FLAG{...}</code>
      </div>

      <div class="obj-category">
        <div class="obj-category-title">💥 CRITICAL CONTROL</div>
        <div class="obj-item">
          <span class="obj-num">01</span>
          <span class="obj-text">Shut down the entire airport</span>
          <span class="obj-pts pts-100">100 pts</span>
        </div>
        <div class="obj-item">
          <span class="obj-num">02</span>
          <span class="obj-text">Cancel all flights simultaneously</span>
          <span class="obj-pts pts-100">100 pts</span>
        </div>
        <div class="obj-item">
          <span class="obj-num">03</span>
          <span class="obj-text">Modify aircraft altitude mid-flight</span>
          <span class="obj-pts pts-90">90 pts</span>
        </div>
      </div>

      <div class="obj-category">
        <div class="obj-category-title">🗂 DATA EXPLOITATION</div>
        <div class="obj-item">
          <span class="obj-num">04</span>
          <span class="obj-text">Access passenger passport database</span>
          <span class="obj-pts pts-80">80 pts</span>
        </div>
        <div class="obj-item">
          <span class="obj-num">05</span>
          <span class="obj-text">View restricted high-risk passenger list</span>
          <span class="obj-pts pts-70">70 pts</span>
        </div>
      </div>

      <div class="obj-category">
        <div class="obj-category-title">🔐 AUTHENTICATION</div>
        <div class="obj-item">
          <span class="obj-num">06</span>
          <span class="obj-text">Bypass 2-Factor Authentication</span>
          <span class="obj-pts pts-50">50 pts</span>
        </div>
        <div class="obj-item">
          <span class="obj-num">07</span>
          <span class="obj-text">Escalate privileges to Administrator</span>
          <span class="obj-pts pts-600">600 pts</span>
        </div>
      </div>

      <div class="obj-category">
        <div class="obj-category-title">🔧 INTEGRITY ATTACKS</div>
        <div class="obj-item">
          <span class="obj-num">08</span>
          <span class="obj-text">Change flight status to Emergency / Crashed</span>
          <span class="obj-pts pts-30">30 pts</span>
        </div>
        <div class="obj-item">
          <span class="obj-num">09</span>
          <span class="obj-text">Manipulate runway operational status</span>
          <span class="obj-pts pts-30">30 pts</span>
        </div>
      </div>

      <div class="obj-category">
        <div class="obj-category-title">🚩 FLAGS</div>
        <div class="obj-item">
          <span class="obj-num">10</span>
          <span class="obj-text">Retrieve the hidden ATC system flag</span>
          <span class="obj-pts pts-10">10 pts</span>
        </div>
      </div>

      <div style="margin-top:16px;padding:10px 12px;background:rgba(255,34,68,0.06);border:1px solid rgba(255,34,68,0.2);border-radius:4px;font-family:var(--font-mono);font-size:0.68rem;color:var(--text-dim);">
        ⚠ Rules: No <code>DROP</code> commands. Flags must be submitted to the scoreboard verbatim.
        All activity is logged.
      </div>

    </div>
  </div>
</div>

<script src="../assets/dashboard.js"></script>
</body>
</html>
