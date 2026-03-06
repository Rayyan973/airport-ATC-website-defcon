<?php
// ============================================================
//  AIRPORTCTF – pages/passenger_panel.php
//  Book / View / Cancel tickets
//  VULN: IDOR – view_id param lets you see any passenger
//  VULN: SQLi – name search not sanitised
// ============================================================
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin('../pages/login.php');

$role    = getRole();
$uid     = $_SESSION['user_id'];
$message = '';
$error   = '';
$sqli_output = '';

// ── Resolve which passenger record to display ─────────────
// IDOR: ?view_id=N shows any passenger
$view_id = isset($_GET['view_id']) ? intval($_GET['view_id']) : null;

// Default: find passenger linked to this employee account
if (!$view_id) {
    $res = mysqli_query($conn, "SELECT * FROM passengers WHERE Name=(
        SELECT Name FROM employees WHERE Employee_ID=$uid LIMIT 1
    ) LIMIT 1");
    $my_passenger = $res ? mysqli_fetch_assoc($res) : null;
    $view_id = $my_passenger['Passenger_ID'] ?? 1;
}

$passenger = getPassengerByID($conn, $view_id);
$tickets   = $passenger ? getTicketsByPassenger($conn, $passenger['Passenger_ID']) : [];

// ── Handle actions ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'book') {
        $pid       = intval($_POST['passenger_id'] ?? $view_id);
        $flight_id = $_POST['flight_id'] ?? '';
        $seat      = $_POST['seat']      ?? '';

        // Check seat not already taken (no sanitisation on seat — CTF)
        $check = mysqli_query($conn, "SELECT * FROM tickets WHERE Flight_ID='$flight_id' AND Seat='$seat'");
        if (mysqli_num_rows($check) > 0) {
            $error = "Seat $seat on $flight_id is already taken.";
        } else {
            mysqli_query($conn, "INSERT INTO tickets (Passenger_ID, Flight_ID, Seat, Status)
                                 VALUES ($pid, '$flight_id', '$seat', 'Confirmed')");
            $message = "Ticket booked successfully! Flight $flight_id · Seat $seat";
        }
        $tickets = getTicketsByPassenger($conn, $view_id);

    } elseif ($action === 'cancel') {
        $tid = intval($_POST['ticket_id'] ?? 0);
        mysqli_query($conn, "UPDATE tickets SET Status='Cancelled' WHERE Ticket_ID=$tid");
        $message = "Ticket #$tid cancelled.";
        $tickets = getTicketsByPassenger($conn, $view_id);

    } elseif ($action === 'search') {
        // ── SQLi: passenger name search — no escaping ──────
        $search = $_POST['search_name'] ?? '';
        $query  = "SELECT * FROM passengers WHERE Name LIKE '%$search%'";
        $res    = mysqli_query($conn, $query);

        if ($res) {
            $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
            ob_start();
            echo '<div class="data-table-wrap" style="margin-top:16px;">';
            echo '<div class="data-table-header"><span class="data-table-title">SEARCH RESULTS</span></div>';
            echo '<table><thead><tr><th>ID</th><th>NAME</th><th>PASSPORT</th><th>RISK</th></tr></thead><tbody>';
            if (empty($rows)) {
                echo '<tr><td colspan="4" class="no-data">No results found</td></tr>';
            } else {
                foreach ($rows as $r) {
                    echo '<tr>';
                    echo '<td class="mono-cell">' . htmlspecialchars($r['Passenger_ID'] ?? '') . '</td>';
                    echo '<td>' . htmlspecialchars($r['Name'] ?? '')     . '</td>';
                    echo '<td class="mono-cell">' . htmlspecialchars($r['Passport'] ?? '') . '</td>';
                    echo '<td><span class="badge ' . riskBadgeClass($r['Risk_Level'] ?? 'Low') . '">'
                         . htmlspecialchars($r['Risk_Level'] ?? '') . '</span></td>';
                    echo '</tr>';
                }
            }
            echo '</tbody></table></div>';
            $sqli_output = ob_get_clean();
        } else {
            // Show DB error — intentional for CTF
            $error = '[DB ERROR] ' . mysqli_error($conn);
        }
    }
}

$all_flights = getFlights($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Passenger Panel — ATC System</title>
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
          <h1>PASSENGER SERVICES</h1>
          <div class="page-subtitle">TICKET BOOKING, MANAGEMENT & PASSENGER RECORDS</div>
        </div>
      </div>

      <?php if ($error):   ?><div class="alert alert-error">⚠ <?= $error ?></div><?php endif; ?>
      <?php if ($message): ?><div class="alert alert-success">✔ <?= htmlspecialchars($message) ?></div><?php endif; ?>

      <!-- Passenger Record (IDOR) -->
      <?php if ($passenger): ?>
      <div class="data-table-wrap" style="margin-bottom:20px;">
        <div class="data-table-header">
          <span class="data-table-title">👤 PASSENGER RECORD</span>
          <span style="font-family:var(--font-mono);font-size:0.65rem;color:var(--text-dim);">
            ?view_id=<?= $passenger['Passenger_ID'] ?>
          </span>
        </div>
        <div style="padding:16px;display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px;">
          <div>
            <div style="font-family:var(--font-mono);font-size:0.62rem;color:var(--text-dim);margin-bottom:4px;">PASSENGER ID</div>
            <div class="mono-cell"><?= $passenger['Passenger_ID'] ?></div>
          </div>
          <div>
            <div style="font-family:var(--font-mono);font-size:0.62rem;color:var(--text-dim);margin-bottom:4px;">FULL NAME</div>
            <div><?= htmlspecialchars($passenger['Name']) ?></div>
          </div>
          <div>
            <div style="font-family:var(--font-mono);font-size:0.62rem;color:var(--text-dim);margin-bottom:4px;">PASSPORT NO.</div>
            <div class="mono-cell"><?= htmlspecialchars($passenger['Passport']) ?></div>
          </div>
          <div>
            <div style="font-family:var(--font-mono);font-size:0.62rem;color:var(--text-dim);margin-bottom:4px;">RISK LEVEL</div>
            <span class="badge <?= riskBadgeClass($passenger['Risk_Level']) ?>">
              <?= htmlspecialchars($passenger['Risk_Level']) ?>
            </span>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Tickets -->
      <div class="data-table-wrap" style="margin-bottom:20px;">
        <div class="data-table-header">
          <span class="data-table-title">🎫 MY TICKETS</span>
        </div>
        <table>
          <thead>
            <tr><th>TICKET ID</th><th>FLIGHT</th><th>ORIGIN</th><th>DESTINATION</th><th>SEAT</th><th>STATUS</th><th>ACTION</th></tr>
          </thead>
          <tbody>
            <?php if (empty($tickets)): ?>
            <tr><td colspan="7" class="no-data">No tickets found</td></tr>
            <?php else: ?>
            <?php foreach ($tickets as $t): ?>
            <tr>
              <td class="mono-cell">#<?= $t['Ticket_ID'] ?></td>
              <td class="mono-cell"><?= htmlspecialchars($t['Flight_ID']) ?></td>
              <td><?= htmlspecialchars($t['Origin'] ?? '—') ?></td>
              <td><?= htmlspecialchars($t['Destination'] ?? '—') ?></td>
              <td class="mono-cell"><?= htmlspecialchars($t['Seat']) ?></td>
              <td>
                <span class="badge <?= $t['Status']==='Confirmed' ? 'badge-ontime' : 'badge-cancelled' ?>">
                  <?= htmlspecialchars($t['Status']) ?>
                </span>
              </td>
              <td>
                <?php if ($t['Status'] === 'Confirmed'): ?>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action"    value="cancel">
                  <input type="hidden" name="ticket_id" value="<?= $t['Ticket_ID'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Book a ticket -->
      <div class="form-panel">
        <h3>🗓 BOOK A TICKET</h3>
        <form method="POST">
          <input type="hidden" name="action"       value="book">
          <input type="hidden" name="passenger_id" value="<?= intval($view_id) ?>">
          <div class="form-row">
            <div class="form-group">
              <label>FLIGHT</label>
              <select name="flight_id" class="form-select">
                <?php foreach ($all_flights as $f): ?>
                <option value="<?= htmlspecialchars($f['Flight_ID']) ?>">
                  <?= htmlspecialchars($f['Flight_ID']) ?> —
                  <?= htmlspecialchars($f['Origin']) ?> →
                  <?= htmlspecialchars($f['Destination']) ?>
                  (<?= htmlspecialchars($f['Status']) ?>)
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group" style="max-width:140px;">
              <label>SEAT</label>
              <input type="text" name="seat" class="form-input" placeholder="e.g. 14A" maxlength="5">
            </div>
            <div class="form-group" style="max-width:140px;justify-content:flex-end;">
              <label>&nbsp;</label>
              <button type="submit" class="btn btn-primary">▶ BOOK TICKET</button>
            </div>
          </div>
        </form>
      </div>

      <!-- Passenger Search (SQLi vuln) -->
      <div class="form-panel">
        <h3>🔍 PASSENGER NAME SEARCH</h3>
        <form method="POST">
          <input type="hidden" name="action" value="search">
          <div class="form-row">
            <div class="form-group">
              <label>SEARCH NAME</label>
              <input type="text" name="search_name" class="form-input"
                     placeholder="Enter passenger name…" autocomplete="off">
            </div>
            <div class="form-group" style="max-width:160px;justify-content:flex-end;">
              <label>&nbsp;</label>
              <button type="submit" class="btn btn-primary">🔍 SEARCH</button>
            </div>
          </div>
        </form>
        <?= $sqli_output ?>
      </div>

    </div>
  </div>
</div>
<script src="../assets/dashboard.js"></script>
</body>
</html>
