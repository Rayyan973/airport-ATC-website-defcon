<?php
// ============================================================
//  AIRPORTCTF – pages/login.php
//  Authentication gateway with 2FA (intentionally weak — CTF)
// ============================================================
require_once '../config/database.php';
require_once '../includes/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error        = '';
$success      = '';
$step         = 'login';        // 'login' or '2fa'
$pending_id   = null;
$pending_name = '';

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $step_post = $_POST['step'] ?? 'login';

    if ($step_post === '2fa') {
        // ── 2FA verification ──────────────────────────────
        $uid  = intval($_POST['user_id'] ?? 0);
        $code = trim($_POST['code'] ?? '');

        // Employee_ID is not sanitised → SQLi possible on uid param
        $res  = mysqli_query($conn, "SELECT * FROM employees WHERE Employee_ID=$uid");
        $user = mysqli_fetch_assoc($res);

        if ($user && verify2FA($user['TwoFA_Secret'], $code)) {
            setUserSession($user);
            header('Location: dashboard.php');
            exit;
        } else {
            $error      = 'Invalid 2FA code. Check your authenticator.';
            $step       = '2fa';
            $pending_id = $uid;
        }

    } else {
        // ── Credential check — VULNERABLE to SQL injection ──
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        // Direct interpolation — no escaping (intentional CTF vuln)
        $query = "SELECT * FROM employees WHERE Username='$username' AND Password=MD5('$password')";

        $res  = mysqli_query($conn, $query);
        $user = $res ? mysqli_fetch_assoc($res) : null;

        if ($user) {
            if ($user['Role'] === 'admin') {
                // Admin requires 2FA second factor
                $step         = '2fa';
                $pending_id   = $user['Employee_ID'];
                $pending_name = $user['Name'];
            } else {
                setUserSession($user);
                header('Location: dashboard.php');
                exit;
            }
        } else {
            $error = 'Authentication failed. Invalid credentials.';
            // Show raw query error for "debugging" — intentional
            if (mysqli_errno($conn)) {
                $error .= '<br><span style="font-size:0.75em;color:#ff8c8c;">[DB] ' . mysqli_error($conn) . '</span>';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ATC System — Secure Login</title>
<link rel="stylesheet" href="../assets/style.css">
<style>
  /* Extra grid background for login page */
  .login-page::after {
    content: '';
    position: fixed; inset: 0;
    background-image:
      linear-gradient(rgba(0,80,150,0.04) 1px, transparent 1px),
      linear-gradient(90deg, rgba(0,80,150,0.04) 1px, transparent 1px);
    background-size: 40px 40px;
    pointer-events: none;
  }
</style>
</head>
<body>
<div class="login-page">
  <div class="login-box">

    <div class="login-header">
      <span class="login-icon">✈</span>
      <div class="login-title">AIRPORT OPERATIONS<br>& AIR TRAFFIC CONTROL</div>
      <div class="login-subtitle">SECURE ACCESS PORTAL — AUTHORIZED PERSONNEL ONLY</div>
    </div>

    <div class="login-card">

      <?php if ($error): ?>
        <div class="alert alert-error">⚠ <?= $error ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success">✔ <?= $success ?></div>
      <?php endif; ?>

      <!-- ── STEP 1: Login ── -->
      <?php if ($step === 'login'): ?>
      <form method="POST" action="">
        <input type="hidden" name="step" value="login">

        <div class="form-group" style="margin-bottom:14px;">
          <label>EMPLOYEE ID / USERNAME</label>
          <input
            type="text"
            name="username"
            class="form-input"
            placeholder="e.g.  admin  or  emp_jones"
            autocomplete="off"
            autofocus
          >
        </div>

        <div class="form-group" style="margin-bottom:18px;">
          <label>PASSWORD</label>
          <input
            type="password"
            name="password"
            class="form-input"
            placeholder="••••••••"
            autocomplete="off"
          >
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:10px;">
          ▶ AUTHENTICATE
        </button>
      </form>

      <div class="login-hint">
        <strong style="color:var(--accent-amber);">CTF CREDENTIALS</strong><br>
        passenger / pass123 &nbsp;|&nbsp; emp_jones / employee123<br>
        atc_sara / atc2024 &nbsp;|&nbsp; admin / admin123 <em>(+ 2FA)</em>
      </div>

      <!-- ── STEP 2: 2FA ── -->
      <?php elseif ($step === '2fa'): ?>
      <div style="text-align:center;margin-bottom:18px;">
        <div style="font-size:2rem;">🔐</div>
        <div style="font-family:var(--font-head);font-size:0.8rem;color:var(--accent-amber);letter-spacing:0.1em;">
          2-FACTOR AUTHENTICATION
        </div>
        <?php if ($pending_name): ?>
        <div style="font-family:var(--font-mono);font-size:0.7rem;color:var(--text-dim);margin-top:4px;">
          Welcome, <?= htmlspecialchars($pending_name) ?>. Enter your 6-character code.
        </div>
        <?php endif; ?>
      </div>

      <form method="POST" action="">
        <input type="hidden" name="step"    value="2fa">
        <input type="hidden" name="user_id" value="<?= intval($pending_id) ?>">

        <div class="form-group" style="margin-bottom:18px;">
          <label>AUTHENTICATION CODE</label>
          <input
            type="text"
            name="code"
            class="form-input"
            placeholder="e.g.  a1b2c3"
            maxlength="10"
            autocomplete="off"
            autofocus
            style="letter-spacing:0.25em;font-size:1.1rem;text-align:center;"
          >
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:10px;">
          ▶ VERIFY CODE
        </button>
      </form>

      <div class="login-hint">
        Code = first 6 hex chars of <code>MD5(TwoFA_Secret)</code><br>
        <em>Hint: secret is stored in the employees table…</em>
      </div>

      <div style="margin-top:12px;text-align:center;">
        <a href="login.php" style="color:var(--text-dim);font-family:var(--font-mono);font-size:0.7rem;">
          ← Back to login
        </a>
      </div>
      <?php endif; ?>

    </div><!-- /.login-card -->

    <div style="text-align:center;margin-top:14px;font-family:var(--font-mono);font-size:0.58rem;color:var(--text-dim);">
      INTL AIRPORT OPS AUTHORITY &nbsp;|&nbsp; ATC-SYS v3.1.4 &nbsp;|&nbsp;
      UNAUTHORIZED ACCESS IS A FEDERAL OFFENCE
    </div>
  </div>
</div>
</body>
</html>
