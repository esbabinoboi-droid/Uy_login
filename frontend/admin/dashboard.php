<?php
require_once __DIR__ . '/../../backend/db.php';
startSession();
requireAdmin();

// Get stats
$db = getDB();
$totalUsers = $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$activeUsers = $db->query('SELECT COUNT(*) FROM users WHERE is_active=1')->fetchColumn();
$totalProducts = $db->query('SELECT COUNT(*) FROM products')->fetchColumn();
$activeProducts = $db->query('SELECT COUNT(*) FROM products WHERE is_active=1')->fetchColumn();
$lowStock = $db->query('SELECT COUNT(*) FROM products WHERE stock<=5 AND stock>0')->fetchColumn();
$outOfStock = $db->query('SELECT COUNT(*) FROM products WHERE stock=0')->fetchColumn();

// Recent users
$recentUsers = $db->query('SELECT id,email,full_name,created_at FROM users ORDER BY created_at DESC LIMIT 5')->fetchAll();
foreach ($recentUsers as &$u) {
  $u['full_name'] = clean(decryptData($u['full_name'] ?? ''));
  $u['email'] = clean(decryptData($u['email'] ?? ''));
}
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — SecureSystem</title>
  <link rel="stylesheet" href="../shared/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .admin-accent {
      color: #7c3aed;
    }

    .stat-icon.purple2 {
      background: #f5f3ff;
    }

    .quick-links {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 16px;
      margin-bottom: 28px;
    }

    .quick-link-card {
      background: white;
      border-radius: var(--radius);
      padding: 20px;
      text-align: center;
      box-shadow: var(--shadow);
      cursor: pointer;
      transition: transform .2s, box-shadow .2s;
      text-decoration: none;
      color: var(--dark);
      display: block;
    }

    .quick-link-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-lg);
      text-decoration: none;
    }

    .quick-link-card .icon {
      font-size: 2rem;
      margin-bottom: 8px;
    }

    .quick-link-card h3 {
      font-size: .9rem;
      font-weight: 600;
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
          <h1>Dashboard</h1>
        </div>
        <div class="topbar-right">
          <span class="text-muted text-small">🛡️ <?= clean($_SESSION['admin_email']) ?></span>
          <a href="<?= BASE_URL ?>/backend/admin_auth.php?action=logout" class="btn btn-secondary btn-sm"><i
              class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
      </div>

      <div class="page-content">

        <p class="text-muted mb-3" style="font-size:.9rem;">
          Welcome back, <strong><?= clean($_SESSION['admin_fullname'] ?? $_SESSION['admin_email']) ?></strong>! Here's
          an overview of your system.
        </p>

        <!-- Stats -->
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-icon blue"><span>👥</span></div>
            <div>
              <div class="stat-label">Total Users</div>
              <div class="stat-value"><?= $totalUsers ?></div>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon green"><span>✅</span></div>
            <div>
              <div class="stat-label">Active Users</div>
              <div class="stat-value"><?= $activeUsers ?></div>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon orange"><span>📦</span></div>
            <div>
              <div class="stat-label">Total Products</div>
              <div class="stat-value"><?= $totalProducts ?></div>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon purple"><span>⚠️</span></div>
            <div>
              <div class="stat-label">Low / Out of Stock</div>
              <div class="stat-value"><?= $lowStock + $outOfStock ?></div>
            </div>
          </div>
        </div>

        <!-- Quick Links -->
        <div class="quick-links">
          <a href="users.php" class="quick-link-card">
            <div class="icon">👥</div>
            <h3>Manage Users</h3>
            <p class="text-muted text-small mt-1"><?= $totalUsers ?> total</p>
          </a>
          <a href="products.php" class="quick-link-card">
            <div class="icon">📦</div>
            <h3>Manage Products</h3>
            <p class="text-muted text-small mt-1"><?= $totalProducts ?> total</p>
          </a>
        </div>

        <!-- Recent Users -->


      </div>
    </div>
  </div>
  <script src="../shared/js/app.js"></script>
</body>

</html>