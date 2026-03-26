<?php
require_once __DIR__ . '/../../backend/db.php';
startSession();
requireAdmin();
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Users — Admin | SecureSystem</title>
  <link rel="stylesheet" href="../shared/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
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
          <h1>Users</h1>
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
            <h2 class="card-title">👥 All Registered Users</h2>
            <div style="display:flex;gap:10px;align-items:center;">
              <div class="search-input-wrap">
                <span class="search-icon"><i class="fas fa-search"></i></span>
                <input type="text" id="srch" placeholder="Search users...">
              </div>
              <button class="btn btn-primary btn-sm" onclick="openCreate()" style="background:#7c3aed;">
                <i class="fas fa-plus"></i> Add User
              </button>
            </div>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Status</th>
                  <th>Joined</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="tbody">
                <tr>
                  <td colspan="7" style="text-align:center;padding:30px;color:#64748b;">
                    <i class="fas fa-spinner fa-spin"></i> Loading...
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- CREATE / EDIT MODAL -->
  <div class="modal-overlay hidden" id="modal">
    <div class="modal-box">
      <div class="modal-header">
        <h3 class="modal-title" id="mtitle">Add User</h3>
        <button class="modal-close" onclick="closeModal('modal')">×</button>
      </div>
      <div id="merr"></div>
      <input type="hidden" id="uid">
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" id="fn" placeholder="Full name">
      </div>
      <div class="form-group">
        <label>Email <span class="text-danger">*</span></label>
        <input type="email" id="fe" placeholder="Enter Email">
      </div>
      <div class="form-group">
        <label>Phone</label>
        <input type="text" id="fph" placeholder="Enter Number">
      </div>
      <div class="form-group">
        <label>Address</label>
        <textarea id="fad"
          style="min-height:60px;width:100%;padding:10px;border:1.5px solid #e2e8f0;border-radius:10px;font-family:inherit;font-size:.9rem;outline:none;resize:vertical;"></textarea>
      </div>
      <div class="form-group">
        <label>
          Password
          <span id="pwRequired" class="text-danger">*</span>
          <small id="pwOptional" class="text-muted hidden"> (leave blank to keep current)</small>
        </label>
        <input type="password" id="fp" placeholder="Enter Password">
      </div>
      <div class="form-group">
        <label>Confirm Password</label>
        <input type="password" id="fcp" placeholder="Confirm password">
      </div>
      <div class="form-group" id="statusGroup" style="display:none;">
        <label>Status</label>
        <select id="fst">
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" onclick="closeModal('modal')">Cancel</button>
        <button class="btn btn-primary" id="sbtn" onclick="save()" style="background:#7c3aed;">
          <i class="fas fa-save"></i> Save
        </button>
      </div>
    </div>
  </div>

  <script src="../shared/js/app.js"></script>
  <script>
    var editing = false;
    document.addEventListener('DOMContentLoaded', load);
    var t;
    document.getElementById('srch').addEventListener('input', function () {
      clearTimeout(t); t = setTimeout(load, 400);
    });

    // ── Load users table ──────────────────────────────────────
    async function load() {
      var q = document.getElementById('srch').value;
      var tb = document.getElementById('tbody');
      tb.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:#64748b;"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>';

      try {
        var r = await fetch('../../backend/admin_users.php?action=get_all&search=' + encodeURIComponent(q));
        var d = await r.json();

        if (!d.success || !d.data || !d.data.length) {
          tb.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:#64748b;">No users found.</td></tr>';
          return;
        }

        tb.innerHTML = d.data.map(function (u) {
          var badge = u.is_active == 1
            ? '<span class="badge badge-success">Active</span>'
            : '<span class="badge badge-danger">Inactive</span>';

          return '<tr>'
            + '<td>' + escapeHtml(String(u.id)) + '</td>'
            + '<td>' + escapeHtml(u.full_name || '—') + '</td>'
            + '<td>' + escapeHtml(u.email) + '</td>'
            + '<td>' + escapeHtml(u.phone || '—') + '</td>'
            + '<td>' + badge + '</td>'
            + '<td class="text-muted text-small">' + formatDate(u.created_at) + '</td>'
            + '<td><div class="flex gap-1">'
            + '<button class="btn btn-warning btn-sm" onclick="openEdit(' + u.id + ')">'
            + '<i class="fas fa-edit"></i> Edit'
            + '</button>'
            + '<button class="btn btn-danger btn-sm" onclick="del(' + u.id + ')">'
            + '<i class="fas fa-trash"></i> Delete'
            + '</button>'
            + '</div></td>'
            + '</tr>';
        }).join('');

      } catch (err) {
        tb.innerHTML = '<tr><td colspan="7" style="text-align:center;color:red;">Error loading users.</td></tr>';
      }
    }




    // ── Open create modal ─────────────────────────────────────
    function openCreate() {
      editing = false;
      document.getElementById('mtitle').textContent = 'Add New User';
      document.getElementById('uid').value = '';
      ['fn', 'fe', 'fph', 'fp', 'fcp'].forEach(function (id) { document.getElementById(id).value = ''; });
      document.getElementById('fad').value = '';
      document.getElementById('merr').innerHTML = '';
      document.getElementById('pwRequired').classList.remove('hidden');
      document.getElementById('pwOptional').classList.add('hidden');
      document.getElementById('statusGroup').style.display = 'none';
      openModal('modal');
    }


    // ── Open edit modal ───────────────────────────────────────
    async function openEdit(id) {
      editing = true;
      document.getElementById('mtitle').textContent = 'Edit User';
      document.getElementById('uid').value = id;
      ['fn', 'fe', 'fph', 'fp', 'fcp'].forEach(function (id) { document.getElementById(id).value = ''; });
      document.getElementById('fad').value = '';
      document.getElementById('merr').innerHTML = '';
      document.getElementById('pwRequired').classList.add('hidden');
      document.getElementById('pwOptional').classList.remove('hidden');
      document.getElementById('statusGroup').style.display = 'block';
      openModal('modal');

      try {
        var r = await fetch('../../backend/admin_users.php?action=get_one&id=' + id);
        var d = await r.json();
        if (d.success) {
          var u = d.data;
          document.getElementById('fn').value = u.full_name || '';
          document.getElementById('fe').value = u.email || '';
          document.getElementById('fph').value = u.phone || '';
          document.getElementById('fad').value = u.address || '';
          document.getElementById('fst').value = u.is_active;
        }
      } catch (err) { console.error('openEdit error:', err); }
    }


    // ── Save (create or update) ───────────────────────────────
    async function save() {
      var btn = document.getElementById('sbtn');
      var fd = new FormData();
      fd.append('action', editing ? 'update' : 'create');
      fd.append('id', document.getElementById('uid').value);
      fd.append('full_name', document.getElementById('fn').value.trim());
      fd.append('email', document.getElementById('fe').value.trim());
      fd.append('phone', document.getElementById('fph').value.trim());
      fd.append('address', document.getElementById('fad').value.trim());
      fd.append('password', document.getElementById('fp').value);
      fd.append('confirm_password', document.getElementById('fcp').value);
      if (editing) fd.append('is_active', document.getElementById('fst').value);

      setButtonLoading(btn, true);
      try {
        var r = await fetch('../../backend/admin_users.php', { method: 'POST', body: fd });
        var d = await r.json();
        if (d.success) {
          closeModal('modal');
          showAlert(d.message, 'success');
          load();
        } else {
          document.getElementById('merr').innerHTML =
            '<div class="alert alert-danger">❌ ' + escapeHtml(d.message) + '</div>';
        }
      } catch (err) {
        document.getElementById('merr').innerHTML =
          '<div class="alert alert-danger">❌ Server error.</div>';
      }
      setButtonLoading(btn, false);
    }


    // ── Delete user ───────────────────────────────────────────
    function del(id) {
      confirmAction('Delete this user permanently? This cannot be undone.', async function () {
        var fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id', id);
        var r = await fetch('../../backend/admin_users.php', { method: 'POST', body: fd });
        var d = await r.json();
        showAlert(d.message, d.success ? 'success' : 'danger');
        if (d.success) load();
      });
    }
  </script>
</body>

</html>