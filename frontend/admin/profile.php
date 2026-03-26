<?php
require_once __DIR__ . '/../../backend/db.php';
startSession();
requireAdmin();
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Admin Accounts — SecureSystem</title>
  <link rel="stylesheet" href="../shared/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .you-badge {
      background: #f5f3ff;
      color: #7c3aed;
      font-size: .62rem;
      font-weight: 700;
      padding: 2px 7px;
      border-radius: 20px;
      margin-left: 5px;
    }

    .my-row {
      background: #faf5ff !important;
    }
  </style>
</head>

<body>
  <div class="dashboard">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <div class="main-content">
      <div class="topbar">
        <div class="flex-center gap-1">
          <button id="menuToggle" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:#64748b;"><i
              class="fas fa-bars"></i></button>
          <h1>Admin Accounts</h1>
        </div>
        <div class="topbar-right">
          <span class="text-muted text-small">🛡️ <?= clean($_SESSION['admin_email']) ?></span>
          <a href="<?= BASE_URL ?>/backend/admin_auth.php?action=logout" class="btn btn-secondary btn-sm"><i
              class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
      </div>

      <div class="page-content">
        <div id="alertBox"></div>
        <div class="card">
          <div class="card-header">
            <div>
              <h2 class="card-title">🛡️ All Admin Accounts</h2>
              <p class="text-muted text-small">Manage all administrator accounts. Cannot delete the last admin.</p>
            </div>
            <div style="display:flex;gap:10px;align-items:center;">
              <div class="search-input-wrap">
                <span class="search-icon"><i class="fas fa-search"></i></span>
                <input type="text" id="srch" placeholder="Search admins...">
              </div>
              <a href="register.php" class="btn btn-primary btn-sm" style="background:#7c3aed;">
                <i class="fas fa-plus"></i> Add Admin
              </a>
            </div>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <th>Full Name</th>
                  <th>Email</th>
                  <th>Status</th>
                  <th>Created</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="tbody">
                <tr>
                  <td colspan="6" style="text-align:center;padding:30px;color:#64748b;"><i
                      class="fas fa-spinner fa-spin"></i> Loading...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- EDIT MODAL -->
  <div class="modal-overlay hidden" id="modal">
    <div class="modal-box">
      <div class="modal-header">
        <h3 class="modal-title" id="mtitle">Edit Admin</h3>
        <button class="modal-close" onclick="closeModal('modal')">×</button>
      </div>
      <div id="merr"></div>
      <input type="hidden" id="aid">
      <div class="form-group"><label>Full Name</label><input type="text" id="fn" placeholder="Full name"></div>
      <div class="form-group"><label>Email <span class="text-danger">*</span></label><input type="email" id="fe"
          placeholder="admin@example.com"></div>
      <div class="form-group"><label>Status</label>
        <select id="fst">
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </div>
      <div style="border-top:1px solid var(--border);padding-top:16px;margin-top:4px;">
        <p class="text-muted text-small" style="margin-bottom:10px;"><i class="fas fa-lock"></i> Change Password
          <small>(leave blank to keep current)</small>
        </p>
        <div class="form-group">
          <label>New Password</label>
          <div class="input-icon-wrap">
            <span class="icon"><i class="fas fa-lock"></i></span>
            <input type="password" id="fp" placeholder="Min 8 chars, letters + numbers">
            <button type="button" onclick="tgl('fp','ei1')"
              style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;"><i
                class="fas fa-eye" id="ei1"></i></button>
          </div>
        </div>
        <div class="form-group">
          <label>Confirm Password</label>
          <div class="input-icon-wrap">
            <span class="icon"><i class="fas fa-lock"></i></span>
            <input type="password" id="fcp" placeholder="Repeat password">
            <button type="button" onclick="tgl('fcp','ei2')"
              style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;"><i
                class="fas fa-eye" id="ei2"></i></button>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" onclick="closeModal('modal')">Cancel</button>
        <button class="btn btn-primary" id="sbtn" onclick="save()" style="background:#7c3aed;"><i
            class="fas fa-save"></i> Save Changes</button>
      </div>
    </div>
  </div>

  <script src="../shared/js/app.js"></script>
  <script>
    var MY_ID = <?= (int) $_SESSION['admin_id'] ?>;
    document.addEventListener('DOMContentLoaded', load);
    var t; document.getElementById('srch').addEventListener('input', function () { clearTimeout(t); t = setTimeout(load, 400); });

    async function load() {
      var q = document.getElementById('srch').value;
      var tb = document.getElementById('tbody');
      tb.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:30px;color:#64748b;"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>';
      try {
        var r = await fetch('../../backend/admin_profile.php?action=get_all&search=' + encodeURIComponent(q));
        var d = await r.json();
        if (!d.success || !d.data || !d.data.length) {
          tb.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:30px;color:#64748b;">No admins found.</td></tr>'; return;
        }
        tb.innerHTML = d.data.map(function (a) {
          var isMe = a.id == MY_ID;
          var youBadge = isMe ? '<span class="you-badge">You</span>' : '';
          var rowCls = isMe ? ' class="my-row"' : '';
          var badge = a.is_active == 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>';
          return '<tr' + rowCls + '>'
            + '<td>' + escapeHtml(String(a.id)) + youBadge + '</td>'
            + '<td>' + escapeHtml(a.full_name || '—') + '</td>'
            + '<td>' + escapeHtml(a.email) + '</td>'
            + '<td>' + badge + '</td>'
            + '<td class="text-muted text-small">' + formatDate(a.created_at) + '</td>'
            + '<td><div class="flex gap-1">'
            + '<button class="btn btn-warning btn-sm" onclick="openEdit(' + a.id + ')"><i class="fas fa-edit"></i> Edit</button>'
            + '<button class="btn btn-danger btn-sm" onclick="del(' + a.id + ',' + (isMe ? 'true' : 'false') + ')"><i class="fas fa-trash"></i> Delete</button>'
            + '</div></td>'
            + '</tr>';
        }).join('');
      } catch (e) {
        tb.innerHTML = '<tr><td colspan="6" style="text-align:center;color:red;">Error loading admins.</td></tr>';
      }
    }


    async function openEdit(id) {
      document.getElementById('aid').value = id;
      ['fn', 'fe', 'fp', 'fcp'].forEach(function (i) { document.getElementById(i).value = ''; });
      document.getElementById('merr').innerHTML = '';
      openModal('modal');
      try {
        var r = await fetch('../../backend/admin_profile.php?action=get_one&id=' + id);
        var d = await r.json();
        if (d.success) {
          document.getElementById('mtitle').textContent = 'Edit: ' + d.data.email;
          document.getElementById('fn').value = d.data.full_name || '';
          document.getElementById('fe').value = d.data.email || '';
          document.getElementById('fst').value = d.data.is_active;
        }
      } catch (e) { }
    }

    async function save() {
      var btn = document.getElementById('sbtn');
      var pw = document.getElementById('fp').value, cpw = document.getElementById('fcp').value;
      if (pw && pw !== cpw) { document.getElementById('merr').innerHTML = '<div class="alert alert-danger">❌ Passwords do not match.</div>'; return; }
      var fd = new FormData();
      fd.append('action', 'update'); fd.append('id', document.getElementById('aid').value);
      fd.append('full_name', document.getElementById('fn').value.trim());
      fd.append('email', document.getElementById('fe').value.trim());
      fd.append('is_active', document.getElementById('fst').value);
      fd.append('password', pw); fd.append('confirm_password', cpw);
      setButtonLoading(btn, true);
      try {
        var r = await fetch('../../backend/admin_profile.php', { method: 'POST', body: fd });
        var d = await r.json();
        if (d.success) { closeModal('modal'); showAlert(d.message, 'success'); load(); }
        else document.getElementById('merr').innerHTML = '<div class="alert alert-danger">❌ ' + escapeHtml(d.message) + '</div>';
      } catch (e) { document.getElementById('merr').innerHTML = '<div class="alert alert-danger">❌ Server error.</div>'; }
      setButtonLoading(btn, false);
    }

    function del(id, isMe) {
      confirmAction(isMe ? '⚠️ Delete YOUR OWN admin account? You will be logged out!' : 'Delete this admin permanently?', async function () {
        var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', id);
        try {
          var r = await fetch('../../backend/admin_profile.php', { method: 'POST', body: fd });
          var d = await r.json();
          if (d.success) { if (d.logout) { alert(d.message); window.location.href = d.redirect; return; } showAlert(d.message, 'success'); load(); }
          else showAlert(d.message, 'danger');
        } catch (e) { showAlert('Delete failed.', 'danger'); }
      });
    }

    function tgl(id, icId) { var i = document.getElementById(id), ic = document.getElementById(icId); i.type = i.type === 'password' ? 'text' : 'password'; ic.className = i.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash'; }
  </script>
</body>

</html>