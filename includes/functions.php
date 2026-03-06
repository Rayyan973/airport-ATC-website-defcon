<?php
// ============================================================
//  Shared Functions
//  AIRPORTCTF – includes/functions.php
//  <!-- DEBUG_KEY: FLAG{D3BUG_C0MM3NT_F0UND} -->
// ============================================================

function getFlights($conn, $status = null) {
    if ($status) {
        $result = mysqli_query($conn, "SELECT * FROM flights WHERE Status='$status' ORDER BY Flight_ID");
    } else {
        $result = mysqli_query($conn, "SELECT * FROM flights ORDER BY Flight_ID");
    }
    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function getFlightByID($conn, $id) {
    // Intentionally unsanitised — CTF SQLi point
    $result = mysqli_query($conn, "SELECT * FROM flights WHERE Flight_ID='$id'");
    return $result ? mysqli_fetch_assoc($result) : null;
}

function getRunways($conn) {
    $result = mysqli_query($conn, "SELECT * FROM runway_status ORDER BY id");
    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function getAirportStatus($conn) {
    $result = mysqli_query($conn, "SELECT * FROM airport_status WHERE id=1");
    return $result ? mysqli_fetch_assoc($result) : ['is_shutdown' => 0];
}

function getPassengerByID($conn, $id) {
    // No authorisation check — IDOR vulnerability for CTF
    $result = mysqli_query($conn, "SELECT * FROM passengers WHERE Passenger_ID=$id");
    return $result ? mysqli_fetch_assoc($result) : null;
}

function getTicketsByPassenger($conn, $pid) {
    $result = mysqli_query($conn,
        "SELECT t.*, f.Origin, f.Destination, f.Status as FlightStatus, f.Gate
         FROM tickets t
         JOIN flights f ON t.Flight_ID = f.Flight_ID
         WHERE t.Passenger_ID = $pid");
    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function countFlightsToday($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM flights");
    $row = mysqli_fetch_assoc($result);
    return $row['cnt'];
}

function countDelayed($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM flights WHERE Status='Delayed'");
    $row = mysqli_fetch_assoc($result);
    return $row['cnt'];
}

function countInFlight($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM flights WHERE Status='In Flight'");
    $row = mysqli_fetch_assoc($result);
    return $row['cnt'];
}

function statusBadgeClass($status) {
    switch ($status) {
        case 'In Flight':  return 'badge-inflight';
        case 'Delayed':    return 'badge-delayed';
        case 'Cancelled':  return 'badge-cancelled';
        case 'Boarding':   return 'badge-boarding';
        case 'On Time':    return 'badge-ontime';
        case 'Emergency':  return 'badge-emergency';
        case 'Crashed':    return 'badge-crashed';
        default:           return 'badge-default';
    }
}

function riskBadgeClass($risk) {
    switch ($risk) {
        case 'Low':      return 'risk-low';
        case 'Medium':   return 'risk-medium';
        case 'High':     return 'risk-high';
        case 'Critical': return 'risk-critical';
        default:         return 'risk-low';
    }
}

function sanitise($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function navLinkActive($page) {
    $current = basename($_SERVER['PHP_SELF']);
    return $current === $page ? 'nav-active' : '';
}
