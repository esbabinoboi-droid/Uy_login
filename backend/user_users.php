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
if ($act === 'get_all')
    getAllUsers();
elseif ($act === 'get_one')
    getOneUser();
elseif ($act === 'update')
    updateUser();
elseif ($act === 'delete')
    deleteUser();
else
    echo json_encode(['success' => false, 'message' => 'Unknown action.']);


function getAllUsers()
{
    try {
        // Fetch all users and decrypt for display (search is done after decrypt)
        $stmt = getDB()->prepare('SELECT id,email,full_name,phone,is_active,created_at FROM users ORDER BY created_at DESC');
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $q = strtolower(trim($_GET['search'] ?? ''));

        $result = [];
        foreach ($rows as $r) {
            $r['email'] = decryptData($r['email'] ?? '');
            $r['full_name'] = decryptData($r['full_name'] ?? '');
            $r['phone'] = decryptData($r['phone'] ?? '');
            // Filter in PHP after decryption
            if ($q && stripos($r['email'], $q) === false && stripos($r['full_name'], $q) === false)
                continue;
            $r['email'] = clean($r['email']);
            $r['full_name'] = clean($r['full_name']);
            $r['phone'] = clean($r['phone']);
            $result[] = $r;
        }
        echo json_encode(['success' => true, 'data' => $result]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}


function getOneUser()
{
    try {
        $id = (int) ($_GET['id'] ?? 0);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID.']);
            return;
        }
        $stmt = getDB()->prepare('SELECT id,email,full_name,phone,address,is_active FROM users WHERE id=? LIMIT 1');
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        if (!$r) {
            echo json_encode(['success' => false, 'message' => 'User not found.']);
            return;
        }
        $r['email'] = clean(decryptData($r['email'] ?? ''));
        $r['full_name'] = clean(decryptData($r['full_name'] ?? ''));
        $r['phone'] = clean(decryptData($r['phone'] ?? ''));
        $r['address'] = clean(decryptData($r['address'] ?? ''));
        echo json_encode(['success' => true, 'data' => $r]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}


function updateUser()
{
    try {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $addr = trim($_POST['address'] ?? '');
        $pw = trim($_POST['password'] ?? '');
        $conf = trim($_POST['confirm_password'] ?? '');

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID.']);
            return;
        }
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

        $s = $db->prepare('SELECT id FROM users WHERE email_hash=? AND id!=? LIMIT 1');
        $s->execute([$emailHash, $id]);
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
            $s->execute([encryptData($email), $emailHash, hashPassword($pw), $name ? encryptData($name) : null, $phone ? encryptData($phone) : null, $addr ? encryptData($addr) : null, $id]);
        } else {
            $s = $db->prepare('UPDATE users SET email=?,email_hash=?,full_name=?,phone=?,address=? WHERE id=?');
            $s->execute([encryptData($email), $emailHash, $name ? encryptData($name) : null, $phone ? encryptData($phone) : null, $addr ? encryptData($addr) : null, $id]);
        }

        if ($id === (int) $_SESSION['user_id'])
            $_SESSION['user_email'] = $email;
        echo json_encode(['success' => true, 'message' => 'User updated successfully.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}


function deleteUser()
{
    try {
        $id = (int) ($_POST['id'] ?? 0);
        $uid = (int) $_SESSION['user_id'];
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID.']);
            return;
        }
        getDB()->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        if ($id === $uid) {
            $_SESSION = [];
            session_destroy();
            echo json_encode(['success' => true, 'message' => 'Your account has been deleted.', 'logout' => true, 'redirect' => BASE_URL . '/frontend/user/login.php']);
        } else {
            echo json_encode(['success' => true, 'message' => 'User deleted successfully.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}
