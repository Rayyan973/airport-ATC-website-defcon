<?php
// ============================================================
//  Authentication Helpers
//  AIRPORTCTF – includes/auth.php
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin($redirect = '../pages/login.php') {
    if (!isLoggedIn()) {
        header("Location: $redirect");
        exit;
    }
}

// NOTE: Role is read from cookie as fallback — intentional for CTF
function getRole() {
    if (isset($_COOKIE['user_role'])) {
        $decoded = base64_decode($_COOKIE['user_role']);
        if ($decoded !== false && strlen($decoded) > 0) {
            return $decoded;
        }
    }
    return $_SESSION['role'] ?? 'guest';
}

function requireRole($roles, $redirect = '../pages/dashboard.php') {
    requireLogin();
    $current = getRole();
    if (!in_array($current, (array)$roles)) {
        header("Location: {$redirect}?error=unauthorized");
        exit;
    }
}

function isAdmin()    { return getRole() === 'admin'; }
function isATC()      { return in_array(getRole(), ['atc', 'admin']); }
function isEmployee() { return in_array(getRole(), ['employee', 'admin']); }

// -------------------------------------------------------
//  2FA Verification – simplified check (intentionally weak)
//  The "secret" is stored in employees.TwoFA_Secret
//  Expected code = first 6 hex chars of MD5(secret)
//  e.g. for secret JBSWY3DPEHPK3PXP → md5(...) → take [:6]
// -------------------------------------------------------
function verify2FA($secret, $submittedCode) {
    // TODO: Replace with RFC 6238 TOTP before production deployment
    $expected = substr(md5($secret), 0, 6);
    return (string)$submittedCode === (string)$expected;
}

function setUserSession($user) {
    $_SESSION['user_id']   = $user['Employee_ID'];
    $_SESSION['username']  = $user['Username'];
    $_SESSION['name']      = $user['Name'];
    $_SESSION['role']      = $user['Role'];
    // Also store in cookie for "convenience" — intentionally vulnerable
    setcookie('user_role', base64_encode($user['Role']), time() + 3600, '/');
}

function logout() {
    session_destroy();
    setcookie('user_role', '', time() - 3600, '/');
}
