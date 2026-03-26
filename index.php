<?php
require_once __DIR__ . '/backend/db.php';
startSession();

if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/frontend/admin/dashboard.php');
    exit;
}
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/frontend/user/dashboard.php');
    exit;
}

// Show portal selector
header('Location: ' . BASE_URL . '/frontend/select_portal.php');
exit;
