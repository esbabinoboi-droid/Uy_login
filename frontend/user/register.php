<?php
require_once __DIR__ . '/../../backend/db.php';
startSession();
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — SecureSystem</title>
  <link rel="stylesheet" href="../shared/css/style.css">
  <style>
    .back-link{display:inline-flex;align-items:center;gap:6px;color:rgba(255,255,255,.6);font-size:.82rem;text-decoration:none;position:absolute;top:24px;left:24px;transition:color .2s;}
    .back-link:hover{color:white;text-decoration:none;}
  </style>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .strength-bar-wrap { height:5px; background:#e2e8f0; border-radius:3px; margin-top:6px; overflow:hidden; }
    .strength-bar { height:100%; width:0; border-radius:3px; transition:width .3s,background .3s; }
    .strength-label { font-size:.75rem; margin-top:4px; }
  </style>
</head>
<body>
<div class="auth-page">
  <a href="../select_portal.php" class="back-link">
    <i class="fas fa-arrow-left"></i> Back to Portal
  </a>
  <div class="auth-box" style="max-width:480px;">
    <div class="auth-logo">
      <div class="logo-icon" style="background:#1a56db;">🔐</div>
      <div><h1>SecureSystem</h1><span>Create Account</span></div>
    </div>
    <h2>Register</h2>
    <p class="subtitle">Create your account to get started.</p>
    <div id="alertBox"></div>
    <div class="form-group">
      <label>Full Name *</label>
      <div class="input-icon-wrap">
        <span class="icon"><i class="fas fa-user"></i></span>
        <input type="text" id="name" placeholder="Your full name">
      </div>
    </div>
    <div class="form-group">
      <label>Email Address *</label>
      <div class="input-icon-wrap">
        <span class="icon"><i class="fas fa-envelope"></i></span>
        <input type="email" id="email" placeholder="you@example.com">
      </div>
    </div>
    <div class="form-group">
      <label>Password *</label>
      <div class="input-icon-wrap">
        <span class="icon"><i class="fas fa-lock"></i></span>
        <input type="password" id="pw" placeholder="Min 8 chars, letters + numbers">
        <button type="button" onclick="togglePw('pw','eye1')" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;">
          <i class="fas fa-eye" id="eye1"></i>
        </button>
      </div>
      <div class="strength-bar-wrap"><div class="strength-bar" id="sbar"></div></div>
      <div class="strength-label text-muted" id="slabel"></div>
    </div>
    <div class="form-group">
      <label>Confirm Password *</label>
      <div class="input-icon-wrap">
        <span class="icon"><i class="fas fa-lock"></i></span>
        <input type="password" id="cpw" placeholder="Repeat your password">
        <button type="button" onclick="togglePw('cpw','eye2')" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;">
          <i class="fas fa-eye" id="eye2"></i>
        </button>
      </div>
    </div>
    <button class="btn btn-primary btn-full mt-2" id="regBtn" onclick="submitReg()">
      <i class="fas fa-user-plus"></i> Create Account
    </button>
    <p class="text-center mt-2 text-small">
      Already have an account? <a href="login.php"><strong>Sign in</strong></a>
    </p>
    <p class="text-center mt-1 text-small">
      <a href="../admin/login.php" style="color:#64748b;">Sign in as Admin instead →</a>
    </p>
  </div>
</div>
<script src="../shared/js/app.js"></script>
<script>
updatePasswordStrengthBar('pw','sbar');

function togglePw(id,iconId) {
  var i=document.getElementById(id), ic=document.getElementById(iconId);
  i.type=i.type==='password'?'text':'password';
  ic.className=i.type==='password'?'fas fa-eye':'fas fa-eye-slash';
}

document.getElementById('pw').addEventListener('input',function(){
  var r=checkPasswordStrength(this.value);
  var bar=document.getElementById('sbar'), lbl=document.getElementById('slabel');
  bar.style.width=((r.level/4)*100)+'%'; bar.style.background=r.color;
  lbl.textContent=r.text; lbl.style.color=r.color;
});

async function submitReg() {
  var btn=document.getElementById('regBtn');
  var name=document.getElementById('name').value.trim();
  var em=document.getElementById('email').value.trim();
  var pw=document.getElementById('pw').value;
  var cpw=document.getElementById('cpw').value;
  clearAlert();

  if (!name) { showAlert('Full name is required.','warning'); return; }
  if (!em||!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) { showAlert('Enter a valid email address.','warning'); return; }
  if (!pw||pw.length<8||!/[A-Za-z]/.test(pw)||!/[0-9]/.test(pw)) { showAlert('Password must be at least 8 characters with letters and numbers.','warning'); return; }
  if (pw!==cpw) { showAlert('Passwords do not match.','warning'); return; }

  setButtonLoading(btn,true);
  try {
    var fd=new FormData();
    fd.append('action','register'); fd.append('full_name',name);
    fd.append('email',em); fd.append('password',pw); fd.append('confirm_password',cpw);
    var r=await fetch('../../backend/user_auth.php',{method:'POST',body:fd});
    var d=await r.json();
    if (d.success) {
      showAlert(d.message,'success');
      setTimeout(function(){ window.location.href=d.redirect; },1200);
    } else { showAlert(d.message,'danger'); }
  } catch(e) { showAlert('Server error. Please try again.','danger'); }
  setButtonLoading(btn,false);
}

document.addEventListener('keydown',function(e){ if(e.key==='Enter') submitReg(); });
</script>
</body></html>
