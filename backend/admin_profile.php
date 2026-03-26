<?php
require_once __DIR__ . '/db.php';
startSession();
requireAdmin();
header('Content-Type: application/json');

$act = $_POST['action'] ?? $_GET['action'] ?? '';
if ($act === 'get_all')
    getAllAdmins();
elseif ($act === 'get_one')
    getOneAdmin();
elseif ($act === 'update')
    updateAdmin();
elseif ($act === 'delete')
    deleteAdmin();
else
    echo json_encode(['success' => false, 'message' => 'Unknown action.']);


function getAllAdmins()
{
    try {
        $stmt = getDB()->prepare('SELECT id,email,full_name,is_active,created_at FROM admins ORDER BY created_at DESC');
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $q = strtolower(trim($_GET['search'] ?? ''));

        $result = [];
        foreach ($rows as $r) {
            $r['email'] = decryptData($r['email'] ?? '');
            $r['full_name'] = decryptData($r['full_name'] ?? '');
            if ($q && stripos($r['email'], $q) === false && stripos($r['full_name'], $q) === false)
                continue;
            $r['email'] = clean($r['email']);
            $r['full_name'] = clean($r['full_name']);
            $result[] = $r;
        }
        echo json_encode(['success' => true, 'data' => $result]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}


function getOneAdmin()
{
    try {
        $id = (int) ($_GET['id'] ?? 0);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID.']);
            return;
        }
        $stmt = getDB()->prepare('SELECT id,email,full_name,is_active FROM admins WHERE id=? LIMIT 1');
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        if (!$r) {
            echo json_encode(['success' => false, 'message' => 'Admin not found.']);
            return;
        }
        $r['email'] = clean(decryptData($r['email'] ?? ''));
        $r['full_name'] = clean(decryptData($r['full_name'] ?? ''));
        echo json_encode(['success' => true, 'data' => $r]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}


function updateAdmin()
{
    try {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pw = trim($_POST['password'] ?? '');
        $conf = trim($_POST['confirm_password'] ?? '');
        $active = (int) ($_POST['is_active'] ?? 1);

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
        $s = $db->prepare('SELECT id FROM admins WHERE email_hash=? AND id!=? LIMIT 1');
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
            $s = $db->prepare('UPDATE admins SET email=?,email_hash=?,password=?,full_name=?,is_active=? WHERE id=?');
            $s->execute([encryptData($email), $emailHash, hashPassword($pw), $name ? encryptData($name) : null, $active, $id]);
        } else {
            $s = $db->prepare('UPDATE admins SET email=?,email_hash=?,full_name=?,is_active=? WHERE id=?');
            $s->execute([encryptData($email), $emailHash, $name ? encryptData($name) : null, $active, $id]);
        }

        if ($id === (int) $_SESSION['admin_id']) {
            $_SESSION['admin_email'] = $email;
            $_SESSION['admin_fullname'] = $name;
        }
        echo json_encode(['success' => true, 'message' => 'Admin updated successfully.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}


function deleteAdmin()
{
    try {
        $id = (int) ($_POST['id'] ?? 0);
        $myId = (int) $_SESSION['admin_id'];
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID.']);
            return;
        }

        $count = getDB()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        if ($count <= 1) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete the last admin.']);
            return;
        }

        getDB()->prepare('DELETE FROM admins WHERE id=?')->execute([$id]);

        if ($id === $myId) {
            $_SESSION = [];
            session_destroy();
            echo json_encode(['success' => true, 'message' => 'Your account was deleted.', 'logout' => true, 'redirect' => BASE_URL . '/frontend/admin/login.php']);
        } else {
            echo json_encode(['success' => true, 'message' => 'Admin deleted successfully.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}
