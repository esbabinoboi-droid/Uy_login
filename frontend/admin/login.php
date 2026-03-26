<?php
require_once __DIR__ . '/../../backend/db.php';
startSession();
if (!empty($_SESSION['admin_id'])) {
  header('Location: dashboard.php');
  exit;
}
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — SecureSystem</title>
  <link rel="stylesheet" href="../shared/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .admin-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: #f5f3ff;
      color: #6d28d9;
      padding: 4px 14px;
      border-radius: 20px;
      font-size: .75rem;
      font-weight: 600;
      margin-bottom: 16px;
    }

    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: rgba(255, 255, 255, .6);
      font-size: .82rem;
      text-decoration: none;
      position: absolute;
      top: 24px;
      left: 24px;
      transition: color .2s;
    }

    .back-link:hover {
      color: white;
      text-decoration: none;
    }
  </style>
</head>

<body>
  <div class="auth-page">

    <div class="auth-box">
      <div class="auth-logo">
        <div class="logo-icon" style="background:#7c3aed;">🛡️</div>
        <div>
          <h1>SecureSystem</h1><span>Admin Portal</span>
        </div>
      </div>

      <div class="text-center mb-2">
        <span class="admin-badge"><i class="fas fa-shield-alt"></i> Admin Access</span>
      </div>

      <h2>Admin Sign In</h2>
      <p class="subtitle">Enter your admin credentials to continue.</p>

      <div id="alertBox"></div>

      <div class="form-group">
        <label>Email Address</label>
        <div class="input-icon-wrap">
          <span class="icon"><i class="fas fa-envelope"></i></span>
          <input type="email" id="email" placeholder="Enter Email" autocomplete="email">
        </div>
      </div>

      <div class="form-group">
        <label>Password</label>
        <div class="input-icon-wrap">
          <span class="icon"><i class="fas fa-lock"></i></span>
          <input type="password" id="password" placeholder="Enter Password">
          <button type="button" onclick="togglePw()"
            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;">
            <i class="fas fa-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <button class="btn btn-full mt-2" id="loginBtn" onclick="submitLogin()"
        style="background:#7c3aed;color:white;border:none;border-radius:var(--radius);padding:13px;font-size:1rem;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;">
        <i class="fas fa-sign-in-alt"></i> Sign In as Admin
      </button>

      <p class="text-center mt-2 text-small">
        No admin account?
        <a href="register.php" style="color:#7c3aed;"><strong>Register here</strong></a>
      </p>
    </div>
  </div>
  <script src="../shared/js/app.js"></script>
  <script>
    async function submitLogin() {
      var btn = document.getElementById('loginBtn');
      var em = document.getElementById('email').value.trim();
      var pw = document.getElementById('password').value;
      if (!em || !pw) { showAlert('Please fill in all fields.', 'warning'); return; }
      setButtonLoading(btn, true); clearAlert();
      try {
        var fd = new FormData();
        fd.append('action', 'login'); fd.append('email', em); fd.append('password', pw);
        var r = await fetch('../../backend/admin_auth.php', { method: 'POST', body: fd });
        var d = await r.json();
        if (d.success && d.redirect) {
          showAlert('Login successful! Redirecting...', 'success');
          setTimeout(function () { window.location.href = d.redirect; }, 500);
        } else {
          showAlert(d.message || 'Login failed.', 'danger');
          setButtonLoading(btn, false);
        }
      } catch (e) {
        showAlert('Server error. Please try again.', 'danger');
        setButtonLoading(btn, false);
      }
    }
    function togglePw() {
      var i = document.getElementById('password'), ic = document.getElementById('eyeIcon');
      i.type = i.type === 'password' ? 'text' : 'password';
      ic.className = i.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Enter') submitLogin(); });
  </script>
</body>

</html>