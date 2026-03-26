<?php
require_once __DIR__ . '/db.php';
startSession();
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'login')
    doLogin();
elseif ($action === 'register')
    doRegister();
elseif ($action === 'logout')
    doLogout();
else
    die(json_encode(['success' => false, 'message' => 'Unknown action.']));


function doLogin()
{
    $email = trim($_POST['email'] ?? '');
    $pw = trim($_POST['password'] ?? '');

    if (!$email || !$pw) {
        echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
        return;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
        return;
    }

    try {
        $hash = hashEmail($email);
        $stmt = getDB()->prepare('SELECT id,email,password,full_name,is_active FROM admins WHERE email_hash=? LIMIT 1');
        $stmt->execute([$hash]);
        $admin = $stmt->fetch();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
        return;
    }

    if (!$admin || !verifyPassword($pw, $admin['password'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        return;
    }
    if (!$admin['is_active']) {
        echo json_encode(['success' => false, 'message' => 'Account is deactivated.']);
        return;
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_email'] = $email; // plain in session only
    $_SESSION['admin_fullname'] = decryptData($admin['full_name'] ?? '') ?: $email;

    echo json_encode(['success' => true, 'redirect' => BASE_URL . '/frontend/admin/dashboard.php']);
}


function doRegister()
{
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pw = trim($_POST['password'] ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    if (!$name) {
        echo json_encode(['success' => false, 'message' => 'Full name is required.']);
        return;
    }
    if (!$email) {
        echo json_encode(['success' => false, 'message' => 'Email is required.']);
        return;
    }
    if (!$pw) {
        echo json_encode(['success' => false, 'message' => 'Password is required.']);
        return;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
        return;
    }
    $err = validatePassword($pw);
    if ($err) {
        echo json_encode(['success' => false, 'message' => $err]);
        return;
    }
    if ($pw !== $confirm) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
        return;
    }

    try {
        $db = getDB();
        $hash = hashEmail($email);

        $s = $db->prepare('SELECT id FROM admins WHERE email_hash=? LIMIT 1');
        $s->execute([$hash]);
        if ($s->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already registered.']);
            return;
        }

        $stmt = $db->prepare('INSERT INTO admins (email,email_hash,password,full_name) VALUES (?,?,?,?)');
        $stmt->execute([
            encryptData($email),
            $hash,
            hashPassword($pw),
            encryptData($name),
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
        return;
    }

    echo json_encode(['success' => true, 'message' => 'Admin account created! You can now log in.', 'redirect' => BASE_URL . '/frontend/admin/login.php']);
}


function doLogout()
{
    $_SESSION = [];
    session_destroy();
    header('Location: ' . BASE_URL . '/frontend/admin/login.php');
    exit;
}
