<?php $pg = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar">
  <div class="sidebar-header">
    <div class="logo-icon" style="background:#7c3aed;">🛡️</div>
    <div>
      <h2>SecureSystem</h2><span>Admin Portal</span>
    </div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Dashboard</div>
    <a href="dashboard.php" class="nav-item <?= $pg === 'dashboard.php' ? 'active' : '' ?>"><span class="icon">📊</span>
      Overview</a>
    <div class="nav-section-label">Manage</div>
    <a href="users.php" class="nav-item <?= $pg === 'users.php' ? 'active' : '' ?>"><span class="icon">👥</span>
      Users</a>
    <a href="products.php" class="nav-item <?= $pg === 'products.php' ? 'active' : '' ?>"><span class="icon">📦</span>
      Products</a>
    <a href="profile.php" class="nav-item <?= $pg === 'profile.php' ? 'active' : '' ?>"><span class="icon">🛡️</span>
      Admin
      Accounts</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar" style="background:#7c3aed;">
        <?= strtoupper(substr($_SESSION['admin_email'] ?? 'A', 0, 1)) ?>
      </div>
      <div class="user-info-text">
        <div class="name"><?= clean($_SESSION['admin_email'] ?? 'Admin') ?></div>
        <div class="role"><?= clean($_SESSION['admin_email'] ?? '') ?></div>
      </div>
    </div>
    <a href="<?= BASE_URL ?>/backend/admin_auth.php?action=logout" class="nav-item" style="color:rgba(255,120,120,.9);">
      <span class="icon">🚪</span> Logout
    </a>
  </div>
</aside>