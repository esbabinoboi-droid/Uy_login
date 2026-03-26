<?php
require_once __DIR__ . '/db.php';
startSession();
header('Content-Type: application/json');

// Determine caller role
$isAdmin = !empty($_SESSION['admin_id']);
$isUser = !empty($_SESSION['user_id']);

if (!$isAdmin && !$isUser) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$act = $_POST['action'] ?? $_GET['action'] ?? '';

// Users can only read
if ($isUser && !$isAdmin && !in_array($act, ['get_all', 'get_one'])) {
    echo json_encode(['success' => false, 'message' => 'Permission denied.']);
    exit;
}

if ($act === 'get_all')
    getAll();
elseif ($act === 'get_one')
    getOne();
elseif ($act === 'create')
    create();
elseif ($act === 'update')
    update();
elseif ($act === 'delete')
    deleteProduct();
else
    echo json_encode(['success' => false, 'message' => 'Unknown action.']);


function getAll()
{
    $db = getDB();
    $q = trim($_GET['search'] ?? '');
    // Users only see active products
    $isAdmin = !empty($_SESSION['admin_id']);
    $activeFilter = $isAdmin ? '' : 'AND is_active=1';

    if ($q) {
        $like = "%$q%";
        $s = $db->prepare("SELECT id,name,description,price,stock,category,image_url,is_active,created_at FROM products WHERE (name LIKE ? OR category LIKE ?) $activeFilter ORDER BY created_at DESC");
        $s->execute([$like, $like]);
    } else {
        $s = $db->prepare("SELECT id,name,description,price,stock,category,image_url,is_active,created_at FROM products WHERE 1=1 $activeFilter ORDER BY created_at DESC");
        $s->execute();
    }
    $rows = $s->fetchAll();
    foreach ($rows as &$r) {
        $r['name'] = clean($r['name']);
        $r['description'] = clean($r['description'] ?? '');
        $r['category'] = clean($r['category'] ?? '');
    }
    echo json_encode(['success' => true, 'data' => $rows]);
}


function getOne()
{
    $id = (int) ($_GET['id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Invalid ID.']);
        return;
    }
    $s = getDB()->prepare('SELECT * FROM products WHERE id=? LIMIT 1');
    $s->execute([$id]);
    $r = $s->fetch();
    if (!$r) {
        echo json_encode(['success' => false, 'message' => 'Not found.']);
        return;
    }
    $r['name'] = clean($r['name']);
    $r['description'] = clean($r['description'] ?? '');
    $r['category'] = clean($r['category'] ?? '');
    echo json_encode(['success' => true, 'data' => $r]);
}


function create()
{
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '0');
    $stock = trim($_POST['stock'] ?? '0');
    $cat = trim($_POST['category'] ?? '');
    $img = trim($_POST['image_url'] ?? '');

    if (!$name) {
        echo json_encode(['success' => false, 'message' => 'Product name is required.']);
        return;
    }
    if (!is_numeric($price) || $price < 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid price.']);
        return;
    }
    if (!is_numeric($stock) || $stock < 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid stock.']);
        return;
    }

    $s = getDB()->prepare('INSERT INTO products (name,description,price,stock,category,image_url) VALUES (?,?,?,?,?,?)');
    $s->execute([$name, $desc, (float) $price, (int) $stock, $cat, $img ?: null]);
    echo json_encode(['success' => true, 'message' => 'Product added successfully.']);
}


function update()
{
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '0');
    $stock = trim($_POST['stock'] ?? '0');
    $cat = trim($_POST['category'] ?? '');
    $img = trim($_POST['image_url'] ?? '');
    $act = (int) ($_POST['is_active'] ?? 1);

    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Invalid ID.']);
        return;
    }
    if (!$name) {
        echo json_encode(['success' => false, 'message' => 'Name is required.']);
        return;
    }

    $s = getDB()->prepare('UPDATE products SET name=?,description=?,price=?,stock=?,category=?,image_url=?,is_active=? WHERE id=?');
    $s->execute([$name, $desc, (float) $price, (int) $stock, $cat, $img ?: null, $act, $id]);
    echo json_encode(['success' => true, 'message' => 'Product updated.']);
}


function deleteProduct()
{
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Invalid ID.']);
        return;
    }
    $s = getDB()->prepare('DELETE FROM products WHERE id=?');
    $s->execute([$id]);
    echo json_encode(['success' => true, 'message' => 'Product deleted.']);
}
