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
  <title>Admin Register — SecureSystem</title>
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

    .strength-bar-wrap {
      height: 5px;
      background: #e2e8f0;
      border-radius: 3px;
      margin-top: 6px;
      overflow: hidden;
    }

    .strength-bar {
      height: 100%;
      width: 0;
      border-radius: 3px;
      transition: width .3s, background .3s;
    }

    .strength-label {
      font-size: .75rem;
      margin-top: 4px;
    }

    .debug-box {
      background: #1e293b;
      color: #7dd3fc;
      font-family: monospace;
      font-size: .78rem;
      padding: 12px;
      border-radius: 8px;
      margin-bottom: 16px;
      word-break: break-all;
      display: none;
      border: 1px solid #334155;
      white-space: pre-wrap;
    }
  </style>
</head>

<body>
  <div class="auth-page">
    <a href="../select_portal.php" class="back-link">
      <i class="fas fa-arrow-left"></i> Back to Portal
    </a>

    <div class="auth-box" style="max-width:460px;">
      <div class="auth-logo">
        <div class="logo-icon" style="background:#7c3aed;">🛡️</div>
        <div>
          <h1>SecureSystem</h1><span>Admin Portal</span>
        </div>
      </div>

      <div class="text-center mb-2">
        <span class="admin-badge"><i class="fas fa-shield-alt"></i> Admin Registration</span>
      </div>

      <h2>Create Admin Account</h2>
      <p class="subtitle">Register a new administrator account.</p>

      <div id="alertBox"></div>
      <div class="debug-box" id="debugBox"></div>

      <!-- Full Name -->
      <div class="form-group">
        <label>Full Name <span class="text-danger">*</span></label>
        <div class="input-icon-wrap">
          <span class="icon"><i class="fas fa-user"></i></span>
          <input type="text" id="name" placeholder="Your full name" autocomplete="name">
        </div>
      </div>

      <!-- Email -->
      <div class="form-group">
        <label>Email Address <span class="text-danger">*</span></label>
        <div class="input-icon-wrap">
          <span class="icon"><i class="fas fa-envelope"></i></span>
          <input type="email" id="email" placeholder="Enter Email" autocomplete="email">
        </div>
      </div>

      <!-- Password -->
      <div class="form-group">
        <label>Password <span class="text-danger">*</span></label>
        <div class="input-icon-wrap">
          <span class="icon"><i class="fas fa-lock"></i></span>
          <input type="password" id="pw" placeholder="Min 8 chars, letters + numbers">
          <button type="button" onclick="tglPw('pw','eye1')"
            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;">
            <i class="fas fa-eye" id="eye1"></i>
          </button>
        </div>
        <div class="strength-bar-wrap">
          <div class="strength-bar" id="sbar"></div>
        </div>
        <div class="strength-label text-muted" id="slabel"></div>
      </div>

      <!-- Confirm Password -->
      <div class="form-group">
        <label>Confirm Password <span class="text-danger">*</span></label>
        <div class="input-icon-wrap">
          <span class="icon"><i class="fas fa-lock"></i></span>
          <input type="password" id="cpw" placeholder="Repeat your password">
          <button type="button" onclick="tglPw('cpw','eye2')"
            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;">
            <i class="fas fa-eye" id="eye2"></i>
          </button>
        </div>
      </div>

      <button class="btn btn-full mt-2" id="regBtn" onclick="submitReg()"
        style="background:#7c3aed;color:white;border:none;border-radius:var(--radius);padding:13px;font-size:1rem;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;">
        <i class="fas fa-user-shield"></i> Create Admin Account
      </button>

      <p class="text-center mt-2 text-small">
        Already have an account?
        <a href="login.php" style="color:#7c3aed;"><strong>Sign in here</strong></a>
      </p>
    </div>
  </div>

  <script src="../shared/js/app.js"></script>
  <script>
    document.getElementById('pw').addEventListener('input', function () {
      var r = checkPasswordStrength(this.value);
      var bar = document.getElementById('sbar'), lbl = document.getElementById('slabel');
      bar.style.width = ((r.level / 4) * 100) + '%'; bar.style.background = r.color;
      lbl.textContent = r.text; lbl.style.color = r.color;
    });

    function tglPw(id, icId) {
      var i = document.getElementById(id), ic = document.getElementById(icId);
      i.type = i.type === 'password' ? 'text' : 'password';
      ic.className = i.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
    }

    async function submitReg() {
      var btn = document.getElementById('regBtn');
      var name = document.getElementById('name').value.trim();
      var email = document.getElementById('email').value.trim();
      var pw = document.getElementById('pw').value;
      var cpw = document.getElementById('cpw').value;

      clearAlert();
      document.getElementById('debugBox').style.display = 'none';

      // Client-side validation
      if (!name) { showAlert('Full name is required.', 'warning'); return; }
      if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showAlert('Enter a valid email address.', 'warning'); return;
      }
      if (!pw || pw.length < 8 || !/[A-Za-z]/.test(pw) || !/[0-9]/.test(pw)) {
        showAlert('Password must be at least 8 characters with letters and numbers.', 'warning'); return;
      }
      if (pw !== cpw) { showAlert('Passwords do not match.', 'warning'); return; }

      setButtonLoading(btn, true);

      try {
        var fd = new FormData();
        fd.append('action', 'register');
        fd.append('full_name', name);
        fd.append('email', email);
        fd.append('password', pw);
        fd.append('confirm_password', cpw);

        var r = await fetch('../../backend/admin_auth.php', { method: 'POST', body: fd });
        var text = await r.text();
        var d;

        try {
          d = JSON.parse(text);
        } catch (e) {
          // PHP returned a non-JSON error — show it in debug box
          document.getElementById('debugBox').style.display = 'block';
          document.getElementById('debugBox').textContent = '⚠️ Server returned:\n\n' + text;
          showAlert('Server error — see debug info below.', 'danger');
          setButtonLoading(btn, false);
          return;
        }

        if (d.success) {
          showAlert(d.message, 'success');
          setTimeout(function () { window.location.href = d.redirect; }, 1200);
        } else {
          showAlert(d.message, 'danger');
        }
      } catch (e) {
        showAlert('Network error: ' + e.message, 'danger');
      }

      setButtonLoading(btn, false);
    }

    document.addEventListener('keydown', function (e) { if (e.key === 'Enter') submitReg(); });
  </script>
</body>

</html>