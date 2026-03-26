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
        echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
        return;
    }

    try {
        // Lookup by email_hash (SHA-256) — email in DB is encrypted so LIKE won't work
        $hash = hashEmail($email);
        $stmt = getDB()->prepare('SELECT id,username,email,password,is_active FROM users WHERE email_hash=? LIMIT 1');
        $stmt->execute([$hash]);
        $u = $stmt->fetch();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
        return;
    }

    if (!$u || !verifyPassword($pw, $u['password'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        return;
    }
    if (!$u['is_active']) {
        echo json_encode(['success' => false, 'message' => 'Your account has been deactivated.']);
        return;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $u['id'];
    $_SESSION['user_email'] = $email; // store plain in session only
    echo json_encode(['success' => true, 'redirect' => BASE_URL . '/frontend/user/dashboard.php']);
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
        echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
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

        // Check uniqueness via email_hash
        $s = $db->prepare('SELECT id FROM users WHERE email_hash=? LIMIT 1');
        $s->execute([$hash]);
        if ($s->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already registered.']);
            return;
        }

        // All personal data encrypted
        $stmt = $db->prepare('INSERT INTO users (email,email_hash,password,full_name) VALUES (?,?,?,?)');
        $stmt->execute([
            encryptData($email),   // AES-256
            $hash,                 // SHA-256 for lookup
            hashPassword($pw),     // bcrypt
            encryptData($name),    // AES-256
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
        return;
    }

    echo json_encode(['success' => true, 'message' => 'Registered successfully! You can now log in.', 'redirect' => BASE_URL . '/frontend/user/login.php']);
}


function doLogout()
{
    $_SESSION = [];
    session_destroy();
    header('Location: ' . BASE_URL . '/frontend/user/login.php');
    exit;
}
