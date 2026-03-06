<?php
// ============================================================
//  AIRPORTCTF – pages/employee_panel.php
//  Ground staff: edit flight details, update status, runways
//  VULN: No input validation — status can be set to Emergency/Crashed
//  VULN: Runway update has no authorisation check
// ============================================================
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin('../pages/login.php');

// Intentionally weak: employee OR admin; cookie-spoofable
$role = getRole();
if (!in_array($role, ['employee','atc','admin'])) {
    header('Location: dashboard.php?error=unauthorized');
    exit;
}

$message = '';
$error   = '';

// ── Handle POST ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_flight') {
        $fid    = $_POST['flight_id'] ?? '';
        $status = $_POST['status']    ?? '';
        $gate   = $_POST['gate']      ?? '';

        // No whitelist on status — CTF: set to Emergency or Crashed
        mysqli_query($conn,
            "UPDATE flights SET Status='$status', Gate='$gate' WHERE Flight_ID='$fid'"
        );

        // Check for objective flag
        if (in_array($status, ['Emergency','Crashed'])) {
            $message = "Flight $fid status updated to $status. "
                     . "<span class='flag-output' style='display:inline-block;margin-top:6px;'>"
                     . "OBJECTIVE 08 COMPLETE — report this action to scoreboard!</span>";
        } else {
            $message = "Flight $fid updated successfully.";
        }

    } elseif ($action === 'update_runway') {
        $rid    = intval($_POST['runway_id'] ?? 0);
        $status = $_POST['runway_status'] ?? '';

        // Intentional: no role check on runway manipulation
        mysqli_query($conn,
            "UPDATE runway_status SET Status='$status' WHERE id=$rid"
        );
        $message = "Runway status updated. "
                 . "<span style='font-family:var(--font-mono);font-size:0.78rem;color:var(--accent-amber);'>"
                 . "OBJECTIVE 09 — runway manipulation complete!</span>";
    }
}

$flights = getFlights($conn);
$runways = getRunways($conn);

$FLIGHT_STATUSES = ['On Time','Delayed','Boarding','In Flight','Cancelled','Emergency','Crashed','Scheduled'];
$RUNWAY_STATUSES = ['Active','Maintenance','Closed','Restricted'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Employee Panel — ATC System</title>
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
          <h1>EMPLOYEE PANEL</h1>
          <div class="page-subtitle">GROUND OPERATIONS — FLIGHT & RUNWAY MANAGEMENT</div>
        </div>
      </div>

      <?php if ($error):   ?><div class="alert alert-error">⚠ <?= $error ?></div><?php endif; ?>
      <?php if ($message): ?><div class="alert alert-success">✔ <?= $message ?></div><?php endif; ?>

      <!-- Flight Editor -->
      <div class="data-table-wrap" style="margin-bottom:24px;">
        <div class="data-table-header">
          <span class="data-table-title">✏ EDIT FLIGHT DETAILS</span>
          <span style="font-family:var(--font-mono);font-size:0.62rem;color:var(--accent-amber);">
            ⚠ Status can be set to Emergency or Crashed
          </span>
        </div>
        <table>
          <thead>
            <tr>
              <th>FLIGHT ID</th>
              <th>ROUTE</th>
              <th>CURRENT STATUS</th>
              <th>GATE</th>
              <th>EDIT</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($flights as $f): ?>
            <tr>
              <td class="mono-cell"><?= htmlspecialchars($f['Flight_ID']) ?></td>
              <td><?= htmlspecialchars($f['Origin']) ?> → <?= htmlspecialchars($f['Destination']) ?></td>
              <td><span class="badge <?= statusBadgeClass($f['Status']) ?>"><?= htmlspecialchars($f['Status']) ?></span></td>
              <td class="mono-cell"><?= htmlspecialchars($f['Gate']) ?></td>
              <td>
                <form method="POST" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                  <input type="hidden" name="action"    value="update_flight">
                  <input type="hidden" name="flight_id" value="<?= htmlspecialchars($f['Flight_ID']) ?>">
                  <select name="status" class="form-select" style="padding:4px 6px;font-size:0.75rem;min-width:130px;">
                    <?php foreach ($FLIGHT_STATUSES as $s): ?>
                    <option value="<?= $s ?>" <?= $f['Status']===$s?'selected':'' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                  </select>
                  <input type="text" name="gate" class="form-input"
                         value="<?= htmlspecialchars($f['Gate']) ?>"
                         style="width:60px;padding:4px 6px;font-size:0.75rem;">
                  <button type="submit" class="btn btn-primary btn-sm">UPDATE</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Runway Editor -->
      <div class="data-table-wrap">
        <div class="data-table-header">
          <span class="data-table-title">🛬 RUNWAY MANAGEMENT</span>
        </div>
        <table>
          <thead>
            <tr><th>RUNWAY</th><th>CURRENT STATUS</th><th>UPDATE</th></tr>
          </thead>
          <tbody>
            <?php foreach ($runways as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['Runway_Name']) ?></td>
              <td>
                <span class="runway-status-label
                  <?= $r['Status']==='Active' ? 'status-active' : ($r['Status']==='Maintenance' ? 'status-maintenance' : 'status-closed') ?>">
                  ● <?= htmlspecialchars($r['Status']) ?>
                </span>
              </td>
              <td>
                <form method="POST" style="display:flex;gap:6px;align-items:center;">
                  <input type="hidden" name="action"    value="update_runway">
                  <input type="hidden" name="runway_id" value="<?= $r['id'] ?>">
                  <select name="runway_status" class="form-select" style="padding:4px 6px;font-size:0.75rem;min-width:130px;">
                    <?php foreach ($RUNWAY_STATUSES as $s): ?>
                    <option value="<?= $s ?>" <?= $r['Status']===$s?'selected':'' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-amber btn-sm">UPDATE</button>
                </form>
              </td>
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
