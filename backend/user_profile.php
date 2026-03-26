<?php
require_once __DIR__ . '/db.php';
startSession();

if (empty($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit;
}

header('Content-Type: application/json');

$act = $_POST['action'] ?? $_GET['action'] ?? '';
if ($act === 'get_me')
    getMe();
elseif ($act === 'update_me')
    updateMe();
elseif ($act === 'delete_me')
    deleteMe();
else
    echo json_encode(['success' => false, 'message' => 'Unknown action.']);


function getMe()
{
    try {
        $stmt = getDB()->prepare('SELECT id,email,full_name,phone,address,created_at FROM users WHERE id=? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        $r = $stmt->fetch();
        if (!$r) {
            echo json_encode(['success' => false, 'message' => 'Not found.']);
            return;
        }
        // Decrypt all fields for display
        $r['email'] = decryptData($r['email'] ?? '') ?: clean($_SESSION['user_email'] ?? '');
        $r['full_name'] = clean(decryptData($r['full_name'] ?? ''));
        $r['phone'] = clean(decryptData($r['phone'] ?? ''));
        $r['address'] = clean(decryptData($r['address'] ?? ''));
        echo json_encode(['success' => true, 'data' => $r]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}


function updateMe()
{
    try {
        $uid = (int) $_SESSION['user_id'];
        $email = trim($_POST['email'] ?? '');
        $name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $addr = trim($_POST['address'] ?? '');
        $pw = trim($_POST['password'] ?? '');
        $conf = trim($_POST['confirm_password'] ?? '');

        if (!$email) {
            echo json_encode(['success' => false, 'message' => 'Email is required.']);
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email.']);
            return;
        }

        $db = getDB();
        $emailHash = hashEmail($email);

        // Check email uniqueness via hash
        $s = $db->prepare('SELECT id FROM users WHERE email_hash=? AND id!=? LIMIT 1');
        $s->execute([$emailHash, $uid]);
        if ($s->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already in use.']);
            return;
        }

        if (!empty($pw)) {
            if ($pw !== $conf) {
                echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
                return;
            }
            $err = validatePassword($pw);
            if ($err) {
                echo json_encode(['success' => false, 'message' => $err]);
                return;
            }
            $s = $db->prepare('UPDATE users SET email=?,email_hash=?,password=?,full_name=?,phone=?,address=? WHERE id=?');
            $s->execute([encryptData($email), $emailHash, hashPassword($pw), $name ? encryptData($name) : null, $phone ? encryptData($phone) : null, $addr ? encryptData($addr) : null, $uid]);
        } else {
            $s = $db->prepare('UPDATE users SET email=?,email_hash=?,full_name=?,phone=?,address=? WHERE id=?');
            $s->execute([encryptData($email), $emailHash, $name ? encryptData($name) : null, $phone ? encryptData($phone) : null, $addr ? encryptData($addr) : null, $uid]);
        }

        $_SESSION['user_email'] = $email;
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}


function deleteMe()
{
    try {
        $uid = (int) $_SESSION['user_id'];
        getDB()->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
        $_SESSION = [];
        session_destroy();
        echo json_encode(['success' => true, 'message' => 'Account deleted.', 'logout' => true, 'redirect' => BASE_URL . '/frontend/user/login.php']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}
