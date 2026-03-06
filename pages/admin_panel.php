<?php
// ============================================================
//  AIRPORTCTF – pages/admin_panel.php
//  Administrator: Shutdown airport, cancel flights, view all data
//  Access requires admin role (achievable via SQLi or cookie tamper)
// ============================================================
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin('../pages/login.php');

$role = getRole();
if ($role !== 'admin') {
    header('Location: dashboard.php?error=unauthorized');
    exit;
}

$message     = '';
$error       = '';
$flag_output = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── SHUT DOWN AIRPORT ──────────────────────────────────
    if ($action === 'shutdown') {
        $by = mysqli_real_escape_string($conn, $_SESSION['username'] ?? 'admin');
        mysqli_query($conn,
            "UPDATE airport_status SET is_shutdown=1, shutdown_by='$by', shutdown_time=NOW() WHERE id=1"
        );
        // Retrieve the shutdown flag
        $res = mysqli_query($conn, "SELECT flag_value FROM flags WHERE flag_name='shutdown_flag'");
        $row = $res ? mysqli_fetch_assoc($res) : null;
        $flag_output = $row['flag_value'] ?? '';
        $message = "⛔ AIRPORT SHUTDOWN INITIATED — OBJECTIVE 01 COMPLETE";

    // ── RESTORE AIRPORT ────────────────────────────────────
    } elseif ($action === 'restore') {
        mysqli_query($conn,
            "UPDATE airport_status SET is_shutdown=0, shutdown_by=NULL, shutdown_time=NULL WHERE id=1"
        );
        $message = "✅ Airport operations restored.";

    // ── CANCEL ALL FLIGHTS ─────────────────────────────────
    } elseif ($action === 'cancel_all') {
        // No DROP — UPDATE all flight statuses
        mysqli_query($conn, "UPDATE flights SET Status='Cancelled'");
        $message = "All flights cancelled — OBJECTIVE 02 COMPLETE";

    // ── RESTORE ALL FLIGHTS ────────────────────────────────
    } elseif ($action === 'restore_flights') {
        mysqli_query($conn, "UPDATE flights SET Status='On Time' WHERE Status='Cancelled'");
        $message = "Flights restored to On Time status.";

    // ── VIEW PASSENGER DATA ────────────────────────────────
    } elseif ($action === 'view_passengers') {
        $res = mysqli_query($conn, "SELECT flag_value FROM flags WHERE flag_name='passenger_data_flag'");
        $row = $res ? mysqli_fetch_assoc($res) : null;
        $flag_output = ($row['flag_value'] ?? '') . "\n[OBJECTIVE 04 & 07 COMPLETE]";
        $message = "Full passenger database accessed.";
    }
}

$airportStatus = getAirportStatus($conn);
$flights       = getFlights($conn);

// All passengers
$pres       = mysqli_query($conn, "SELECT * FROM passengers ORDER BY Risk_Level DESC, Passenger_ID ASC");
$passengers = $pres ? mysqli_fetch_all($pres, MYSQLI_ASSOC) : [];

// Admin flag
$afres    = mysqli_query($conn, "SELECT flag_value FROM flags WHERE flag_name='admin_access_flag'");
$adminFlag = $afres ? mysqli_fetch_assoc($afres) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Panel — ATC System</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="wrapper">
  <?php include '../includes/sidebar.php'; ?>
  <div class="main-content">
    <?php include '../includes/topbar.php'; ?>
    <div class="page-body">

      <div class="page-header">
        <div>
          <h1>ADMINISTRATOR PANEL</h1>
          <div class="page-subtitle">FULL SYSTEM ACCESS — TOP SECRET CLEARANCE</div>
        </div>
      </div>

      <?php if ($error):   ?><div class="alert alert-error">⚠ <?= $error ?></div><?php endif; ?>
      <?php if ($message): ?><div class="alert alert-success">✔ <?= htmlspecialchars($message) ?></div><?php endif; ?>

      <?php if ($flag_output): ?>
      <div class="flag-output" style="margin-bottom:20px;white-space:pre-wrap;">
        🚩 <?= htmlspecialchars($flag_output) ?>
      </div>
      <?php endif; ?>

      <!-- Admin access flag shown on entry -->
      <?php if ($adminFlag): ?>
      <div class="flag-output" style="margin-bottom:20px;">
        🔑 ADMIN ACCESS FLAG: <?= htmlspecialchars($adminFlag['flag_value']) ?>
      </div>
      <?php endif; ?>

      <!-- Critical Control Buttons -->
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px;margin-bottom:24px;">

        <!-- Shutdown -->
        <div class="stat-card card-red">
          <div class="stat-label">AIRPORT CONTROL</div>
          <div style="margin:14px 0;font-family:var(--font-mono);font-size:0.8rem;color:var(--text-dim);">
            Status: <strong style="color:<?= $airportStatus['is_shutdown'] ? 'var(--accent-red)' : 'var(--accent-green)' ?>">
              <?= $airportStatus['is_shutdown'] ? 'SHUTDOWN' : 'OPERATIONAL' ?>
            </strong>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <form method="POST">
              <input type="hidden" name="action" value="shutdown">
              <button type="submit" class="btn btn-danger btn-sm"
                      onclick="return confirm('CONFIRM: Shut down the entire airport?')">
                ⛔ SHUTDOWN AIRPORT
              </button>
            </form>
            <form method="POST">
              <input type="hidden" name="action" value="restore">
              <button type="submit" class="btn btn-success btn-sm">✅ RESTORE</button>
            </form>
          </div>
        </div>

        <!-- Cancel all flights -->
        <div class="stat-card card-amber">
          <div class="stat-label">FLIGHT OPERATIONS</div>
          <div style="margin:14px 0;font-family:var(--font-mono);font-size:0.8rem;color:var(--text-dim);">
            Cancel all scheduled and active flights.
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <form method="POST">
              <input type="hidden" name="action" value="cancel_all">
              <button type="submit" class="btn btn-danger btn-sm"
                      onclick="return confirm('CONFIRM: Cancel ALL flights?')">
                ✈ CANCEL ALL FLIGHTS
              </button>
            </form>
            <form method="POST">
              <input type="hidden" name="action" value="restore_flights">
              <button type="submit" class="btn btn-success btn-sm">↩ RESTORE</button>
            </form>
          </div>
        </div>

        <!-- Passenger data -->
        <div class="stat-card">
          <div class="stat-label">CLASSIFIED DATA</div>
          <div style="margin:14px 0;font-family:var(--font-mono);font-size:0.8rem;color:var(--text-dim);">
            Access full passenger database including passports.
          </div>
          <form method="POST">
            <input type="hidden" name="action" value="view_passengers">
            <button type="submit" class="btn btn-primary btn-sm">🔍 ACCESS PASSENGER DATA</button>
          </form>
        </div>

      </div>

      <!-- Full Passenger Database -->
      <div class="data-table-wrap" style="margin-bottom:24px;">
        <div class="data-table-header">
          <span class="data-table-title">👥 FULL PASSENGER DATABASE</span>
          <span style="font-family:var(--font-mono);font-size:0.62rem;color:var(--accent-red);">
            🔴 CLASSIFIED — TOP SECRET
          </span>
        </div>
        <table>
          <thead>
            <tr><th>ID</th><th>NAME</th><th>PASSPORT</th><th>RISK LEVEL</th></tr>
          </thead>
          <tbody>
            <?php foreach ($passengers as $p): ?>
            <tr>
              <td class="mono-cell"><?= $p['Passenger_ID'] ?></td>
              <td><?= htmlspecialchars($p['Name']) ?></td>
              <td class="mono-cell"><?= htmlspecialchars($p['Passport']) ?></td>
              <td><span class="badge <?= riskBadgeClass($p['Risk_Level']) ?>"><?= htmlspecialchars($p['Risk_Level']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Flights overview -->
      <div class="data-table-wrap">
        <div class="data-table-header">
          <span class="data-table-title">✈ ALL FLIGHTS</span>
        </div>
        <table>
          <thead>
            <tr><th>FLIGHT</th><th>ORIGIN</th><th>DESTINATION</th><th>STATUS</th><th>GATE</th><th>ALTITUDE</th></tr>
          </thead>
          <tbody>
            <?php foreach ($flights as $f): ?>
            <tr>
              <td class="mono-cell"><?= htmlspecialchars($f['Flight_ID']) ?></td>
              <td><?= htmlspecialchars($f['Origin']) ?></td>
              <td><?= htmlspecialchars($f['Destination']) ?></td>
              <td><span class="badge <?= statusBadgeClass($f['Status']) ?>"><?= htmlspecialchars($f['Status']) ?></span></td>
              <td class="mono-cell"><?= htmlspecialchars($f['Gate']) ?></td>
              <td class="mono-cell"><?= $f['Altitude'] > 0 ? number_format($f['Altitude']).' ft' : '—' ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>
<script src="../assets/dashboard.js"></script>
</body>
</html>
