<?php $pg = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar">
  <div class="sidebar-header">
    <div class="logo-icon" style="background:#1a56db;">🔐</div>
    <div><h2>SecureSystem</h2><span>User Portal</span></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Menu</div>
    <a href="dashboard.php" class="nav-item <?= $pg==='dashboard.php'?'active':'' ?>"><span class="icon">📦</span> Products</a>
    <a href="profile.php"   class="nav-item <?= $pg==='profile.php'  ?'active':'' ?>"><span class="icon">👤</span> My Profile</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar" style="background:#1a56db;"><?= strtoupper(substr($_SESSION['user_email']??'U',0,1)) ?></div>
      <div class="user-info-text">
        <div class="name"><?= clean($_SESSION['user_email']??'User') ?></div>
        <div class="role"><?= clean($_SESSION['user_email']??'') ?></div>
      </div>
    </div>
    <a href="<?= BASE_URL ?>/backend/user_auth.php?action=logout" class="nav-item" style="color:rgba(255,120,120,.9);">
      <span class="icon">🚪</span> Logout
    </a>
  </div>
</aside>
