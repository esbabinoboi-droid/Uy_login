<?php
require_once __DIR__ . '/../../backend/db.php';
startSession();
requireUser();
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Products — SecureSystem</title>
  <link rel="stylesheet" href="../shared/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="dashboard">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">

    <div class="topbar">
      <div class="flex-center gap-1">
        <button id="menuToggle" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:#64748b;"><i class="fas fa-bars"></i></button>
        <h1>Products</h1>
      </div>
      <div class="topbar-right">
        <span class="text-muted text-small">👤 <?= clean($_SESSION['user_email']) ?></span>
        <a href="<?= BASE_URL ?>/backend/user_auth.php?action=logout" class="btn btn-secondary btn-sm"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </div>

    <div class="page-content">
      <div id="alertBox"></div>

      <!-- Search + Filter -->
      <div class="card" style="padding:20px;margin-bottom:20px;">
        <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
          <div class="search-input-wrap" style="flex:1;min-width:200px;">
            <span class="search-icon"><i class="fas fa-search"></i></span>
            <input type="text" id="srch" placeholder="Search products by name or category...">
          </div>
        </div>
      </div>

      <!-- Products Grid -->
      <div id="productGrid" class="products-grid">
        <div style="grid-column:1/-1;text-align:center;padding:40px;color:#64748b;">
          <i class="fas fa-spinner fa-spin fa-2x"></i>
          <p style="margin-top:12px;">Loading products...</p>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- PRODUCT VIEW MODAL -->
<div class="modal-overlay hidden" id="vmodal">
  <div class="modal-box modal-lg">
    <div class="modal-header"><h3 class="modal-title">Product Details</h3><button class="modal-close" onclick="closeModal('vmodal')">×</button></div>
    <div id="vc"></div>
    <div class="modal-footer"><button class="btn btn-secondary" onclick="closeModal('vmodal')">Close</button></div>
  </div>
</div>

<script src="../shared/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', load);
var t; document.getElementById('srch').addEventListener('input',function(){ clearTimeout(t); t=setTimeout(load,400); });

async function load() {
  var q=document.getElementById('srch').value;
  var grid=document.getElementById('productGrid');
  grid.innerHTML='<div style="grid-column:1/-1;text-align:center;padding:40px;color:#64748b;"><i class="fas fa-spinner fa-spin fa-2x"></i><p style="margin-top:12px;">Loading...</p></div>';
  try {
    var r=await fetch('../../backend/products.php?action=get_all&search='+encodeURIComponent(q));
    var d=await r.json();
    if (!d.success||!d.data||!d.data.length) {
      grid.innerHTML='<div style="grid-column:1/-1;text-align:center;padding:60px;color:#64748b;"><div style="font-size:3rem;margin-bottom:16px;">📦</div><p>No products available right now.</p></div>';
      return;
    }
    grid.innerHTML=d.data.map(function(p){
      var imgHtml=p.image_url
        ?'<img src="'+escapeHtml(p.image_url)+'" alt="'+escapeHtml(p.name)+'" style="width:100%;height:100%;object-fit:cover;" onerror="this.parentNode.innerHTML=\'📦\'">'
        :'📦';
      var stockHtml=p.stock<=0
        ?'<span class="badge badge-danger">Out of stock</span>'
        :p.stock<=5
        ?'<span class="badge badge-warning">⚠️ Low: '+p.stock+'</span>'
        :'<span class="text-muted text-small">Stock: '+p.stock+'</span>';
      return '<div class="product-card">'
        +'<div class="product-img">'+imgHtml+'</div>'
        +'<div class="product-body">'
          +'<div class="product-name">'+escapeHtml(p.name)+'</div>'
          +(p.category?'<div class="product-category"><span class="badge badge-info">'+escapeHtml(p.category)+'</span></div>':'')
          +(p.description?'<div class="product-description">'+escapeHtml(p.description.substring(0,80))+(p.description.length>80?'…':'')+'</div>':'')
        +'</div>'
        +'<div class="product-footer">'
          +'<span class="product-price">'+formatCurrency(p.price)+'</span>'
          +stockHtml
        +'</div>'
        +'<div style="padding:0 16px 16px;">'
          +'<button class="btn btn-outline btn-sm" style="width:100%;" onclick="viewProduct('+p.id+')"><i class="fas fa-eye"></i> View Details</button>'
        +'</div>'
      +'</div>';
    }).join('');
  } catch(e) {
    grid.innerHTML='<div style="grid-column:1/-1;text-align:center;padding:40px;color:#ef4444;">Failed to load products.</div>';
  }
}

async function viewProduct(id) {
  var r=await fetch('../../backend/products.php?action=get_one&id='+id);
  var d=await r.json(); if(!d.success) return; var p=d.data;
  var stockHtml=p.stock<=0
    ?'<span class="badge badge-danger" style="font-size:.85rem;">Out of stock</span>'
    :p.stock<=5
    ?'<span class="badge badge-warning" style="font-size:.85rem;">⚠️ Low stock: '+p.stock+'</span>'
    :'<span style="color:#64748b;">In stock: <strong>'+p.stock+'</strong></span>';
  document.getElementById('vc').innerHTML=
    '<div style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start;">'
    +(p.image_url?'<img src="'+escapeHtml(p.image_url)+'" style="width:150px;height:150px;object-fit:cover;border-radius:12px;" onerror="this.style.display=\'none\'">':'<div style="width:150px;height:150px;background:#f1f5f9;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:4rem;">📦</div>')
    +'<div style="flex:1;min-width:200px;">'
      +'<h2 style="margin-bottom:8px;">'+escapeHtml(p.name)+'</h2>'
      +(p.category?'<span class="badge badge-info" style="margin-bottom:12px;display:inline-block;">'+escapeHtml(p.category)+'</span>':'')
      +'<div style="font-size:2rem;font-weight:700;color:var(--primary);margin:12px 0;">'+formatCurrency(p.price)+'</div>'
      +'<div style="margin-bottom:12px;">'+stockHtml+'</div>'
      +(p.description?'<p style="color:#475569;line-height:1.7;">'+escapeHtml(p.description)+'</p>':'')
    +'</div></div>';
  openModal('vmodal');
}
</script>
</body></html>
