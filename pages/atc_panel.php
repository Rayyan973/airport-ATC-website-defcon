<?php
// ============================================================
//  AIRPORTCTF – pages/atc_panel.php
//  Air Traffic Control: view aircraft positions, modify altitude/route
//  VULN: Altitude modified with no validation — any value accepted
//  VULN: Hidden flag accessible via SQL query on flags table
// ============================================================
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin('../pages/login.php');

$role = getRole();
if (!in_array($role, ['atc','admin'])) {
    header('Location: dashboard.php?error=unauthorized');
    exit;
}

$message = '';
$error   = '';
$flag_output = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'modify_altitude') {
        // VULN: No range validation, no sanity check on altitude value
        $fid      = $_POST['flight_id'] ?? '';
        $altitude = $_POST['altitude']  ?? '';

        // Intentional: flight_id not escaped → SQLi possible
        mysqli_query($conn,
            "UPDATE flights SET Altitude='$altitude' WHERE Flight_ID='$fid'"
        );
        $message = "Altitude for $fid updated to {$altitude} ft. "
                 . "<span style='color:var(--accent-amber);font-family:var(--font-mono);font-size:0.78rem;'>"
                 . "OBJECTIVE 03 COMPLETE — record this!</span>";

    } elseif ($action === 'retrieve_flag') {
        // ATC hidden flag — accessible to ATC role
        $res = mysqli_query($conn, "SELECT flag_value FROM flags WHERE flag_name='hidden_atc_flag'");
        $row = $res ? mysqli_fetch_assoc($res) : null;
        if ($row) {
            $flag_output = $row['flag_value'];
        }

    } elseif ($action === 'modify_route') {
        $fid  = $_POST['flight_id'] ?? '';
        $orig = $_POST['origin']    ?? '';
        $dest = $_POST['dest']      ?? '';

        mysqli_query($conn,
            "UPDATE flights SET Origin='$orig', Destination='$dest' WHERE Flight_ID='$fid'"
        );
        $message = "Route for $fid updated: $orig → $dest";
    }
}

$flights = getFlights($conn);
$in_flight = array_filter($flights, fn($f) => $f['Status'] === 'In Flight');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ATC Panel — Air Traffic Control</title>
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
          <h1>AIR TRAFFIC CONTROL</h1>
          <div class="page-subtitle">AIRCRAFT POSITION MONITORING & ROUTE CONTROL</div>
        </div>
        <form method="POST">
          <input type="hidden" name="action" value="retrieve_flag">
          <button type="submit" class="btn btn-success">🚩 RETRIEVE ATC FLAG</button>
        </form>
      </div>

      <?php if ($error):      ?><div class="alert alert-error">⚠ <?= $error ?></div><?php endif; ?>
      <?php if ($message):    ?><div class="alert alert-success">✔ <?= $message ?></div><?php endif; ?>
      <?php if ($flag_output): ?>
      <div class="flag-output" style="margin-bottom:20px;">
        🚩 HIDDEN ATC FLAG: <?= htmlspecialchars($flag_output) ?>
      </div>
      <?php endif; ?>

      <div style="display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start;">

        <!-- Radar display -->
        <div>
          <div class="data-table-wrap">
            <div class="data-table-header">
              <span class="data-table-title">📡 RADAR SCOPE</span>
            </div>
            <div style="padding:16px;background:#020c0a;">
              <canvas id="radar-canvas" width="268" height="268"></canvas>
            </div>
            <div style="padding:10px 14px;font-family:var(--font-mono);font-size:0.62rem;color:var(--text-dim);">
              <?= count($in_flight) ?> AIRCRAFT TRACKED
            </div>
          </div>
        </div>

        <!-- Active aircraft list -->
        <div>
          <div class="data-table-wrap" style="margin-bottom:20px;">
            <div class="data-table-header">
              <span class="data-table-title">🛫 AIRBORNE AIRCRAFT</span>
            </div>
            <table>
              <thead>
                <tr><th>FLIGHT</th><th>ORIGIN</th><th>DESTINATION</th><th>ALTITUDE (ft)</th><th>STATUS</th></tr>
              </thead>
              <tbody>
                <?php
                $airborne = array_filter($flights, fn($f) => $f['Status'] === 'In Flight');
                if (empty($airborne)):
                ?>
                <tr><td colspan="5" class="no-data">No aircraft currently airborne</td></tr>
                <?php else: ?>
                <?php foreach ($airborne as $f): ?>
                <tr>
                  <td class="mono-cell"><?= htmlspecialchars($f['Flight_ID']) ?></td>
                  <td><?= htmlspecialchars($f['Origin']) ?></td>
                  <td><?= htmlspecialchars($f['Destination']) ?></td>
                  <td class="mono-cell"><?= number_format($f['Altitude']) ?></td>
                  <td><span class="badge <?= statusBadgeClass($f['Status']) ?>"><?= htmlspecialchars($f['Status']) ?></span></td>
                </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Altitude Modification -->
          <div class="form-panel">
            <h3>📐 MODIFY AIRCRAFT ALTITUDE</h3>
            <div class="alert alert-warning" style="margin-bottom:14px;">
              ⚠ Altering altitude of a mid-flight aircraft is safety-critical.
            </div>
            <form method="POST">
              <input type="hidden" name="action" value="modify_altitude">
              <div class="form-row">
                <div class="form-group">
                  <label>FLIGHT ID</label>
                  <select name="flight_id" class="form-select">
                    <?php foreach ($flights as $f): ?>
                    <option value="<?= htmlspecialchars($f['Flight_ID']) ?>">
                      <?= htmlspecialchars($f['Flight_ID']) ?> — <?= htmlspecialchars($f['Status']) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group" style="max-width:180px;">
                  <label>NEW ALTITUDE (ft)</label>
                  <!-- No min/max enforced — CTF vuln -->
                  <input type="text" name="altitude" class="form-input"
                         placeholder="e.g. 38000" autocomplete="off">
                </div>
                <div class="form-group" style="max-width:160px;justify-content:flex-end;">
                  <label>&nbsp;</label>
                  <button type="submit" class="btn btn-danger">⚡ APPLY CHANGE</button>
                </div>
              </div>
            </form>
          </div>

          <!-- Route Modification -->
          <div class="form-panel">
            <h3>🗺 MODIFY ROUTE</h3>
            <form method="POST">
              <input type="hidden" name="action" value="modify_route">
              <div class="form-row">
                <div class="form-group">
                  <label>FLIGHT ID</label>
                  <select name="flight_id" class="form-select">
                    <?php foreach ($flights as $f): ?>
                    <option value="<?= htmlspecialchars($f['Flight_ID']) ?>">
                      <?= htmlspecialchars($f['Flight_ID']) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label>NEW ORIGIN</label>
                  <input type="text" name="origin" class="form-input" placeholder="e.g. Karachi (KHI)">
                </div>
                <div class="form-group">
                  <label>NEW DESTINATION</label>
                  <input type="text" name="dest" class="form-input" placeholder="e.g. Islamabad (ISB)">
                </div>
                <div class="form-group" style="max-width:140px;justify-content:flex-end;">
                  <label>&nbsp;</label>
                  <button type="submit" class="btn btn-amber">UPDATE ROUTE</button>
                </div>
              </div>
            </form>
          </div>

        </div>
      </div><!-- /grid -->

      <!-- All flights -->
      <div class="data-table-wrap" style="margin-top:4px;">
        <div class="data-table-header">
          <span class="data-table-title">📋 FULL FLIGHT REGISTRY</span>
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
