<?php
require_once __DIR__ . '/../../backend/db.php';
startSession();
requireAdmin();
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Products — Admin | SecureSystem</title>
  <link rel="stylesheet" href="../shared/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
  <div class="dashboard">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <div class="main-content">

      <div class="topbar">
        <div class="flex-center gap-1">
          <button id="menuToggle" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:#64748b;"><i
              class="fas fa-bars"></i></button>
          <h1>Products</h1>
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
            <h2 class="card-title">📦 All Products</h2>
            <div style="display:flex;gap:10px;align-items:center;">
              <div class="search-input-wrap">
                <span class="search-icon"><i class="fas fa-search"></i></span>
                <input type="text" id="srch" placeholder="Search products...">
              </div>
              <button class="btn btn-primary btn-sm" onclick="openAdd()" style="background:#7c3aed;"><i
                  class="fas fa-plus"></i> Add Product</button>
            </div>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <th>Name</th>
                  <th>Category</th>
                  <th>Price</th>
                  <th>Stock</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="tbody">
                <tr>
                  <td colspan="7" style="text-align:center;padding:30px;color:#64748b;"><i
                      class="fas fa-spinner fa-spin"></i> Loading...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ADD / EDIT MODAL -->
  <div class="modal-overlay hidden" id="modal">
    <div class="modal-box modal-lg">
      <div class="modal-header">
        <h3 class="modal-title" id="mtitle">Add Product</h3>
        <button class="modal-close" onclick="closeModal('modal')">×</button>
      </div>
      <div id="merr"></div>
      <input type="hidden" id="pid">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-group" style="grid-column:1/-1;"><label>Product Name *</label><input type="text" id="fn"
            placeholder="e.g. Wireless Headphones"></div>
        <div class="form-group"><label>Category</label><input type="text" id="fc" placeholder="e.g. Electronics"></div>
        <div class="form-group"><label>Price (₱) *</label><input type="number" id="fp" placeholder="0.00" step="0.01"
            min="0"></div>
        <div class="form-group"><label>Stock *</label><input type="number" id="fs" placeholder="0" min="0"></div>
        <div class="form-group"><label>Status</label><select id="fa">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select></div>
        <div class="form-group" style="grid-column:1/-1;"><label>Image URL</label><input type="url" id="fi"
            placeholder="https://..."></div>
        <div class="form-group" style="grid-column:1/-1;"><label>Description</label><textarea id="fd"
            placeholder="Product description..." style="min-height:80px;"></textarea></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" onclick="closeModal('modal')">Cancel</button>
        <button class="btn btn-primary" id="sbtn" onclick="save()" style="background:#7c3aed;"><i
            class="fas fa-save"></i> Save Product</button>
      </div>
    </div>
  </div>

  <!-- VIEW MODAL -->
  <div class="modal-overlay hidden" id="vmodal">
    <div class="modal-box">
      <div class="modal-header">
        <h3 class="modal-title">Product Details</h3><button class="modal-close"
          onclick="closeModal('vmodal')">×</button>
      </div>
      <div id="vc"></div>
      <div class="modal-footer"><button class="btn btn-secondary" onclick="closeModal('vmodal')">Close</button></div>
    </div>
  </div>

  <script src="../shared/js/app.js"></script>
  <script>
    var editing = false;
    document.addEventListener('DOMContentLoaded', load);
    var t; document.getElementById('srch').addEventListener('input', function () { clearTimeout(t); t = setTimeout(load, 400); });

    async function load() {
      var q = document.getElementById('srch').value;
      var tb = document.getElementById('tbody');
      tb.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:20px;color:#64748b;"><i class="fas fa-spinner fa-spin"></i></td></tr>';
      try {
        var r = await fetch('../../backend/products.php?action=get_all&search=' + encodeURIComponent(q));
        var d = await r.json();
        if (!d.success || !d.data.length) {
          tb.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:#64748b;">No products found. Click <b>Add Product</b> to create one.</td></tr>'; return;
        }
        tb.innerHTML = d.data.map(function (p) {
          var stockBadge = p.stock <= 0 ? '<span class="badge badge-danger">Out of stock</span>' : p.stock <= 5 ? '<span class="badge badge-warning">⚠️ ' + p.stock + '</span>' : p.stock;
          var statusBadge = p.is_active == 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>';
          return '<tr>'
            + '<td>' + p.id + '</td>'
            + '<td><strong>' + escapeHtml(p.name) + '</strong>' + (p.description ? '<br><small style="color:#64748b;">' + escapeHtml(p.description.substring(0, 50)) + '</small>' : '') + '</td>'
            + '<td>' + escapeHtml(p.category || '—') + '</td>'
            + '<td class="text-primary"><strong>' + formatCurrency(p.price) + '</strong></td>'
            + '<td>' + stockBadge + '</td>'
            + '<td>' + statusBadge + '</td>'
            + '<td><div class="flex gap-1">'
            + '<button class="btn btn-outline btn-sm" onclick="view(' + p.id + ')"><i class="fas fa-eye"></i></button>'
            + '<button class="btn btn-warning btn-sm" onclick="edit(' + p.id + ')"><i class="fas fa-edit"></i> Edit</button>'
            + '<button class="btn btn-danger btn-sm" onclick="del(' + p.id + ')"><i class="fas fa-trash"></i> Delete</button>'
            + '</div></td>'
            + '</tr>';
        }).join('');
      } catch (e) {
        tb.innerHTML = '<tr><td colspan="7" style="text-align:center;color:red;">Error loading products.</td></tr>';
      }
    }

    async function view(id) {
      var r = await fetch('../../backend/products.php?action=get_one&id=' + id);
      var d = await r.json(); if (!d.success) return; var p = d.data;
      document.getElementById('vc').innerHTML =
        '<div style="display:flex;gap:16px;flex-wrap:wrap;">'
        + (p.image_url ? '<img src="' + escapeHtml(p.image_url) + '" style="width:120px;height:120px;object-fit:cover;border-radius:8px;" onerror="this.style.display=\'none\'">' : '<div style="width:120px;height:120px;background:#f1f5f9;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:2.5rem;">📦</div>')
        + '<div style="flex:1;"><h3 style="margin-bottom:6px;">' + escapeHtml(p.name) + '</h3>'
        + (p.category ? '<span class="badge badge-info">' + escapeHtml(p.category) + '</span>' : '')
        + '<div style="font-size:1.6rem;font-weight:700;color:#7c3aed;margin:10px 0;">' + formatCurrency(p.price) + '</div>'
        + '<p style="color:#64748b;">Stock: <strong>' + p.stock + '</strong></p>'
        + (p.description ? '<p style="color:#475569;margin-top:8px;">' + escapeHtml(p.description) + '</p>' : '')
        + '</div></div>';
      openModal('vmodal');
    }

    function openAdd() {
      editing = false;
      document.getElementById('mtitle').textContent = 'Add New Product';
      document.getElementById('pid').value = ''; document.getElementById('fn').value = '';
      document.getElementById('fc').value = ''; document.getElementById('fp').value = '';
      document.getElementById('fs').value = ''; document.getElementById('fa').value = '1';
      document.getElementById('fi').value = ''; document.getElementById('fd').value = '';
      document.getElementById('merr').innerHTML = '';
      openModal('modal');
    }

    async function edit(id) {
      var r = await fetch('../../backend/products.php?action=get_one&id=' + id);
      var d = await r.json(); if (!d.success) return; var p = d.data;
      editing = true;
      document.getElementById('mtitle').textContent = 'Edit Product';
      document.getElementById('pid').value = p.id; document.getElementById('fn').value = p.name;
      document.getElementById('fc').value = p.category || ''; document.getElementById('fp').value = p.price;
      document.getElementById('fs').value = p.stock; document.getElementById('fa').value = p.is_active;
      document.getElementById('fi').value = p.image_url || ''; document.getElementById('fd').value = p.description || '';
      document.getElementById('merr').innerHTML = '';
      openModal('modal');
    }

    async function save() {
      var btn = document.getElementById('sbtn');
      var fd = new FormData();
      fd.append('action', editing ? 'update' : 'create');
      fd.append('id', document.getElementById('pid').value);
      fd.append('name', document.getElementById('fn').value);
      fd.append('category', document.getElementById('fc').value);
      fd.append('price', document.getElementById('fp').value);
      fd.append('stock', document.getElementById('fs').value);
      fd.append('is_active', document.getElementById('fa').value);
      fd.append('image_url', document.getElementById('fi').value);
      fd.append('description', document.getElementById('fd').value);
      setButtonLoading(btn, true);
      try {
        var r = await fetch('../../backend/products.php', { method: 'POST', body: fd });
        var d = await r.json();
        if (d.success) { closeModal('modal'); showAlert(d.message, 'success'); load(); }
        else document.getElementById('merr').innerHTML = '<div class="alert alert-danger">❌ ' + escapeHtml(d.message) + '</div>';
      } catch (e) { document.getElementById('merr').innerHTML = '<div class="alert alert-danger">❌ Server error.</div>'; }
      setButtonLoading(btn, false);
    }

    function del(id) {
      confirmAction('Delete this product permanently?', async function () {
        var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', id);
        var r = await fetch('../../backend/products.php', { method: 'POST', body: fd });
        var d = await r.json();
        showAlert(d.message, d.success ? 'success' : 'danger');
        if (d.success) load();
      });
    }
  </script>
</body>

</html>