<?php
require_once __DIR__ . '/../../backend/db.php';
startSession();
requireUser();
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile — SecureSystem</title>
  <link rel="stylesheet" href="../shared/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* ── Tabs ── */
    .tabs {
      display:flex; gap:0; border-bottom:2px solid var(--border);
      margin-bottom:24px;
    }
    .tab-btn {
      padding:11px 24px; border:none; background:none; cursor:pointer;
      font-family:var(--font); font-size:.9rem; font-weight:600;
      color:var(--muted); border-bottom:3px solid transparent;
      margin-bottom:-2px; transition:all .2s; display:flex; align-items:center; gap:8px;
    }
    .tab-btn.active { color:var(--primary); border-bottom-color:var(--primary); }
    .tab-btn:hover:not(.active) { color:var(--dark); background:#f8fafc; }
    .tab-pane { display:none; }
    .tab-pane.active { display:block; }

    /* ── Profile banner ── */
    .profile-banner {
      background:linear-gradient(135deg, #1a56db 0%, #0ea5e9 100%);
      border-radius:var(--radius); padding:28px 32px; color:white;
      margin-bottom:24px; display:flex; align-items:center; gap:20px;
    }
    .p-avatar {
      width:68px; height:68px; border-radius:50%;
      background:rgba(255,255,255,.25); border:3px solid rgba(255,255,255,.45);
      display:flex; align-items:center; justify-content:center;
      font-size:1.8rem; font-weight:700; flex-shrink:0; color:white;
    }
    .profile-banner h2 { font-size:1.3rem; margin-bottom:4px; }
    .profile-banner p  { opacity:.8; font-size:.88rem; margin:2px 0; }
    .profile-banner small { opacity:.55; font-size:.75rem; }

    /* ── You badge ── */
    .you-badge {
      background:#dbeafe; color:#1e40af; font-size:.62rem; font-weight:700;
      padding:2px 7px; border-radius:20px; margin-left:5px; vertical-align:middle;
    }
    .my-row { background:#f0f9ff !important; }

    /* ── Danger zone ── */
    .danger-zone {
      border:2px solid #fecaca; border-radius:var(--radius);
      padding:20px; margin-top:24px; background:#fff5f5;
    }
    .danger-zone h3 { color:var(--danger); font-size:.95rem; margin-bottom:6px; }

    /* ── Strength bar ── */
    .str-wrap { height:5px; background:#e2e8f0; border-radius:3px; margin-top:6px; overflow:hidden; }
    .str-bar  { height:100%; width:0; border-radius:3px; transition:width .3s,background .3s; }
    .str-lbl  { font-size:.73rem; margin-top:3px; }
  </style>
</head>
<body>
<div class="dashboard">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">

    <!-- Topbar -->
    <div class="topbar">
      <div class="flex-center gap-1">
        <button id="menuToggle" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:#64748b;">
          <i class="fas fa-bars"></i>
        </button>
        <h1>Profile</h1>
      </div>
      <div class="topbar-right">
        <span class="text-muted text-small">👤 <?= clean($_SESSION['user_email']) ?></span>
        <a href="<?= BASE_URL ?>/backend/user_auth.php?action=logout" class="btn btn-secondary btn-sm">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      </div>
    </div>

    <div class="page-content">
      <div id="alertBox"></div>

      <!-- Profile Banner -->
      <div class="profile-banner">
        <div class="p-avatar" id="avatarLetter">?</div>
        <div>
          <h2 id="bannerName">Loading...</h2>
          <p id="bannerEmail"></p>
          <small id="bannerJoined"></small>
        </div>
      </div>

      <!-- Tabs -->
      <div class="tabs">
        <button class="tab-btn active" id="tabBtn1" onclick="switchTab('pane1',this)">
          <i class="fas fa-user"></i> My Profile
        </button>
        <button class="tab-btn" id="tabBtn2" onclick="switchTab('pane2',this)">
          <i class="fas fa-users"></i> All Users
        </button>
      </div>

      <!-- ══ PANE 1: My Profile ══ -->
      <div id="pane1" class="tab-pane active">
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">✏️ Update My Profile</h2>
          </div>
          <div style="padding:0 28px 28px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:20px;">

              <div class="form-group" style="grid-column:1/-1;">
                <label>Full Name</label>
                <div class="input-icon-wrap">
                  <span class="icon"><i class="fas fa-user"></i></span>
                  <input type="text" id="myName" placeholder="Your full name">
                </div>
              </div>

              <div class="form-group" style="grid-column:1/-1;">
                <label>Email Address <span class="text-danger">*</span></label>
                <div class="input-icon-wrap">
                  <span class="icon"><i class="fas fa-envelope"></i></span>
                  <input type="email" id="myEmail" placeholder="email@example.com">
                </div>
              </div>

              <div class="form-group" style="grid-column:1/-1;">
                <label>Phone</label>
                <div class="input-icon-wrap">
                  <span class="icon"><i class="fas fa-phone"></i></span>
                  <input type="text" id="myPhone" placeholder="+63 912 345 6789">
                </div>
              </div>

              <div class="form-group" style="grid-column:1/-1;">
                <label>Address</label>
                <textarea id="myAddr" rows="3"
                  style="width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:var(--radius);font-family:var(--font);font-size:.9rem;outline:none;resize:vertical;"
                  placeholder="Your address..."></textarea>
              </div>

              <!-- Change Password -->
              <div style="grid-column:1/-1;border-top:1px solid var(--border);padding-top:16px;margin-top:4px;">
                <p style="font-weight:700;font-size:.9rem;margin-bottom:4px;">Change Password</p>
                <small class="text-muted">Leave blank to keep your current password.</small>
              </div>

              <div class="form-group">
                <label>New Password</label>
                <div class="input-icon-wrap">
                  <span class="icon"><i class="fas fa-lock"></i></span>
                  <input type="password" id="myPw" placeholder="Min 8 chars, letters + numbers">
                  <button type="button" onclick="tglPw('myPw','e1')"
                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;">
                    <i class="fas fa-eye" id="e1"></i>
                  </button>
                </div>
                <div class="str-wrap"><div class="str-bar" id="sbar"></div></div>
                <div class="str-lbl text-muted" id="slbl"></div>
              </div>

              <div class="form-group">
                <label>Confirm Password</label>
                <div class="input-icon-wrap">
                  <span class="icon"><i class="fas fa-lock"></i></span>
                  <input type="password" id="myCpw" placeholder="Repeat new password">
                  <button type="button" onclick="tglPw('myCpw','e2')"
                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;">
                    <i class="fas fa-eye" id="e2"></i>
                  </button>
                </div>
              </div>
            </div>

            <button class="btn btn-primary" id="saveBtn" onclick="saveProfile()">
              <i class="fas fa-save"></i> Save Changes
            </button>

            <!-- Danger Zone -->
            <div class="danger-zone">
              <h3><i class="fas fa-exclamation-triangle"></i> Danger Zone</h3>
              <p class="text-small text-muted" style="margin-bottom:12px;">
                Permanently delete your account. This cannot be undone.
              </p>
              <button class="btn btn-danger btn-sm" onclick="deleteMyAccount()">
                <i class="fas fa-trash"></i> Delete My Account
              </button>
            </div>
          </div>
        </div>
      </div><!-- /pane1 -->

      <!-- ══ PANE 2: All Users ══ -->
      <div id="pane2" class="tab-pane">
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">👥 All Registered Users</h2>
            <div class="search-input-wrap">
              <span class="search-icon"><i class="fas fa-search"></i></span>
              <input type="text" id="userSrch" placeholder="Search name or email...">
            </div>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <th>Full Name</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Status</th>
                  <th>Joined</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="userTbody">
                <tr><td colspan="7" style="text-align:center;padding:30px;color:#64748b;">
                  Loading users...
                </td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div><!-- /pane2 -->

    </div>
  </div>
</div>

<!-- ══ EDIT USER MODAL ══ -->
<div class="modal-overlay hidden" id="editModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3 class="modal-title" id="editTitle">Edit User</h3>
      <button class="modal-close" onclick="closeModal('editModal')">×</button>
    </div>
    <div id="editErr"></div>
    <input type="hidden" id="editId">
    <div class="form-group">
      <label>Full Name</label>
      <input type="text" id="editName" placeholder="Full name">
    </div>
    <div class="form-group">
      <label>Email <span class="text-danger">*</span></label>
      <input type="email" id="editEmail" placeholder="email@example.com">
    </div>
    <div class="form-group">
      <label>Phone</label>
      <input type="text" id="editPhone" placeholder="+63 912 345 6789">
    </div>
    <div class="form-group">
      <label>Address</label>
      <textarea id="editAddr" rows="2"
        style="width:100%;padding:10px;border:1.5px solid #e2e8f0;border-radius:10px;font-family:inherit;font-size:.9rem;outline:none;resize:vertical;"></textarea>
    </div>
    <div class="form-group">
      <label>New Password <small class="text-muted">(leave blank to keep current)</small></label>
      <input type="password" id="editPw" placeholder="Min 8 chars, letters + numbers">
    </div>
    <div class="form-group">
      <label>Confirm Password</label>
      <input type="password" id="editCpw" placeholder="Repeat password">
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
      <button class="btn btn-primary" id="editSaveBtn" onclick="saveUser()">
        <i class="fas fa-save"></i> Save Changes
      </button>
    </div>
  </div>
</div>

<script src="../shared/js/app.js"></script>
<script>
var MY_ID       = <?= (int)$_SESSION['user_id'] ?>;
var usersLoaded = false;

// ── On load ───────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
  loadMyProfile();
  loadUsers(); // load immediately so tab 2 is ready
});

// ── Tab switch ────────────────────────────────────────────
function switchTab(paneId, btn) {
  document.querySelectorAll('.tab-pane').forEach(function(p){ p.classList.remove('active'); });
  document.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.remove('active'); });
  document.getElementById(paneId).classList.add('active');
  btn.classList.add('active');
}

// ── Password strength ─────────────────────────────────────
document.getElementById('myPw').addEventListener('input', function() {
  var r   = checkPasswordStrength(this.value);
  var bar = document.getElementById('sbar');
  var lbl = document.getElementById('slbl');
  bar.style.width      = ((r.level/4)*100)+'%';
  bar.style.background = r.color;
  lbl.textContent      = r.text;
  lbl.style.color      = r.color;
});

function tglPw(id, icId) {
  var i  = document.getElementById(id);
  var ic = document.getElementById(icId);
  i.type = i.type==='password'?'text':'password';
  ic.className = i.type==='password'?'fas fa-eye':'fas fa-eye-slash';
}

// ── Load own profile ──────────────────────────────────────
async function loadMyProfile() {
  try {
    var r = await fetch('../../backend/user_profile.php?action=get_me');
    var d = await r.json();
    if (!d.success) { showAlert(d.message,'danger'); return; }
    var u = d.data;
    document.getElementById('myName').value     = u.full_name || '';
    document.getElementById('myEmail').value    = u.email     || '';
    document.getElementById('myPhone').value    = u.phone     || '';
    document.getElementById('myAddr').value     = u.address   || '';
    // Banner
    document.getElementById('bannerName').textContent   = u.full_name || u.username;
    document.getElementById('bannerEmail').textContent  = u.email;
    document.getElementById('bannerJoined').textContent = 'Member since ' + formatDate(u.created_at);
    document.getElementById('avatarLetter').textContent = (u.full_name||u.username||'?').charAt(0).toUpperCase();
  } catch(e) { showAlert('Failed to load profile.','danger'); }
}

// ── Save own profile ──────────────────────────────────────
async function saveProfile() {
  var btn = document.getElementById('saveBtn');
  var pw  = document.getElementById('myPw').value;
  var cpw = document.getElementById('myCpw').value;
  clearAlert();

  if (!document.getElementById('myEmail').value.trim()) {
    showAlert('Email is required.','warning'); return;
  }
  if (pw && pw!==cpw) { showAlert('Passwords do not match.','warning'); return; }

  var fd = new FormData();
  fd.append('action',           'update_me');
  fd.append('full_name',        document.getElementById('myName').value.trim());
  fd.append('email',            document.getElementById('myEmail').value.trim());
  fd.append('phone',            document.getElementById('myPhone').value.trim());
  fd.append('address',          document.getElementById('myAddr').value.trim());
  fd.append('password',         pw);
  fd.append('confirm_password', cpw);

  setButtonLoading(btn, true);
  try {
    var r = await fetch('../../backend/user_profile.php',{method:'POST',body:fd});
    var d = await r.json();
    if (d.success) {
      showAlert(d.message,'success');
      document.getElementById('myPw').value  = '';
      document.getElementById('myCpw').value = '';
      loadMyProfile();
    } else { showAlert(d.message,'danger'); }
  } catch(e) { showAlert('Server error.','danger'); }
  setButtonLoading(btn, false);
}

// ── Delete own account ────────────────────────────────────
function deleteMyAccount() {
  confirmAction('⚠️ Permanently delete YOUR account? Cannot be undone!', async function() {
    var fd = new FormData();
    fd.append('action','delete_me');
    try {
      var r = await fetch('../../backend/user_profile.php',{method:'POST',body:fd});
      var d = await r.json();
      if (d.success) { alert(d.message); window.location.href = d.redirect; }
      else showAlert(d.message,'danger');
    } catch(e) { showAlert('Failed.','danger'); }
  });
}

// ── Load all users ────────────────────────────────────────
async function loadUsers() {
  var q  = document.getElementById('userSrch').value;
  var tb = document.getElementById('userTbody');
      tb.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:#64748b;"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>';

  try {
    // ✅ Uses user_users.php — no admin required
    var r = await fetch('../../backend/user_users.php?action=get_all&search='+encodeURIComponent(q));
    var d = await r.json();

    if (!d.success || !d.data || !d.data.length) {
      tb.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:#64748b;">No users found.</td></tr>';
      return;
    }

    tb.innerHTML = d.data.map(function(u){
      var isMe     = (u.id == MY_ID);
      var rowAttr  = isMe ? ' class="my-row"' : '';
      var youBadge = isMe ? '<span class="you-badge">You</span>' : '';
      var badge = u.is_active==1
        ? '<span class="badge badge-success">Active</span>'
        : '<span class="badge badge-danger">Inactive</span>';

      return '<tr'+rowAttr+'>'
        +'<td>'+escapeHtml(String(u.id))+youBadge+'</td>'
        +'<td>'+escapeHtml(u.full_name||'—')+'</td>'
        +'<td>'+escapeHtml(u.email)+'</td>'
        +'<td>'+escapeHtml(u.phone||'—')+'</td>'
        +'<td>'+badge+'</td>'
        +'<td class="text-muted text-small">'+formatDate(u.created_at)+'</td>'
        +'<td><div class="flex gap-1">'
          +'<button class="btn btn-warning btn-sm" onclick="openEditUser('+u.id+')">'
            +'<i class="fas fa-edit"></i> Edit'
          +'</button>'
          +'<button class="btn btn-danger btn-sm" onclick="delUser('+u.id+','+(isMe?'true':'false')+')">'
            +'<i class="fas fa-trash"></i> Delete'
          +'</button>'
        +'</div></td>'
      +'</tr>';
    }).join('');

  } catch(e) {
    tb.innerHTML = '<tr><td colspan="7" style="text-align:center;color:red;">Error loading users. Check console.</td></tr>';
    console.error('loadUsers error:', e);
  }
}

// Debounced search
var st;
document.getElementById('userSrch').addEventListener('input', function(){
  clearTimeout(st); st = setTimeout(loadUsers, 400);
});


// ── Open edit user modal ──────────────────────────────────
async function openEditUser(id) {
  document.getElementById('editId').value = id;
  ['editName','editEmail','editPhone','editPw','editCpw'].forEach(function(i){
    document.getElementById(i).value = '';
  });
  document.getElementById('editAddr').value  = '';
  document.getElementById('editErr').innerHTML = '';
  openModal('editModal');

  try {
    // ✅ Uses user_users.php
    var r = await fetch('../../backend/user_users.php?action=get_one&id='+id);
    var d = await r.json();
    if (d.success) {
      var u = d.data;
      document.getElementById('editTitle').textContent = 'Edit User';
      document.getElementById('editName').value  = u.full_name || '';
      document.getElementById('editEmail').value = u.email     || '';
      document.getElementById('editPhone').value = u.phone     || '';
      document.getElementById('editAddr').value  = u.address   || '';
    }
  } catch(e) { console.error(e); }
}

// ── Save edited user ──────────────────────────────────────
async function saveUser() {
  var btn = document.getElementById('editSaveBtn');
  var pw  = document.getElementById('editPw').value;
  var cpw = document.getElementById('editCpw').value;

  if (pw && pw!==cpw) {
    document.getElementById('editErr').innerHTML =
      '<div class="alert alert-danger">❌ Passwords do not match.</div>';
    return;
  }

  var fd = new FormData();
  fd.append('action',           'update');
  fd.append('id',               document.getElementById('editId').value);
  fd.append('full_name',        document.getElementById('editName').value.trim());
  fd.append('email',            document.getElementById('editEmail').value.trim());
  fd.append('phone',            document.getElementById('editPhone').value.trim());
  fd.append('address',          document.getElementById('editAddr').value.trim());
  fd.append('password',         pw);
  fd.append('confirm_password', cpw);

  setButtonLoading(btn, true);
  try {
    // ✅ Uses user_users.php
    var r = await fetch('../../backend/user_users.php',{method:'POST',body:fd});
    var d = await r.json();
    if (d.success) {
      closeModal('editModal');
      showAlert(d.message,'success');
      loadUsers();
      // Refresh profile banner if editing own account
      if (document.getElementById('editId').value == MY_ID) loadMyProfile();
    } else {
      document.getElementById('editErr').innerHTML =
        '<div class="alert alert-danger">❌ '+escapeHtml(d.message)+'</div>';
    }
  } catch(e) {
    document.getElementById('editErr').innerHTML =
      '<div class="alert alert-danger">❌ Server error.</div>';
  }
  setButtonLoading(btn, false);
}

// ── Delete user ───────────────────────────────────────────
function delUser(id, isMe) {
  var msg = isMe
    ? '⚠️ Delete YOUR OWN account? You will be logged out immediately!'
    : 'Delete this user permanently? Cannot be undone.';

  confirmAction(msg, async function() {
    var fd = new FormData();
    // ✅ Uses user_users.php for both own-delete and other-delete
    fd.append('action', 'delete');
    fd.append('id', id);

    try {
      var r = await fetch('../../backend/user_users.php',{method:'POST',body:fd});
      var d = await r.json();
      if (d.success) {
        if (d.logout) { alert(d.message); window.location.href = d.redirect; return; }
        showAlert(d.message,'success');
        loadUsers();
      } else { showAlert(d.message,'danger'); }
    } catch(e) { showAlert('Delete failed.','danger'); }
  });
}
</script>
</body>
</html>
