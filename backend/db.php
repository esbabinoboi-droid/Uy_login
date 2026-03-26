<?php

define('DB_HOST', 'localhost');
define('DB_NAME', 'users');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// AES-256 key — change this string, never share it
define('ENCRYPT_KEY_RAW', 'ChangeMeToALongRandomSecret_2024!#$%');
define('ENCRYPT_KEY', hash('sha256', ENCRYPT_KEY_RAW, true)); // always 32 bytes

// Auto-detect BASE_URL
$_doc = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '/');
$_dir = rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..')), '/');
define('BASE_URL', str_replace($_doc, '', $_dir));


function getDB()
{
    static $pdo = null;
    if ($pdo !== null)
        return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('DB error: ' . $e->getMessage());
        $msg = 'Cannot connect to database. Check DB settings in backend/db.php';
        $isAjax = !empty($_POST['action']) || !empty($_GET['action']);
        if ($isAjax) {
            header('Content-Type: application/json');
            die(json_encode(['success' => false, 'message' => $msg]));
        }
        die('<p style="font-family:Arial;color:red;padding:30px;">' . $msg . '</p>');
    }
    return $pdo;
}

function encryptData($text)
{
    if ($text === null || $text === '')
        return null;
    $iv = openssl_random_pseudo_bytes(16);
    $cipher = openssl_encrypt($text, 'AES-256-CBC', ENCRYPT_KEY, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv) . ':' . base64_encode($cipher);
}

function decryptData($stored)
{
    if (empty($stored))
        return '';
    if (strpos($stored, ':') !== false) {
        $parts = explode(':', $stored, 2);
        if (count($parts) === 2) {
            $iv = base64_decode($parts[0], true);
            $cipher = base64_decode($parts[1], true);
            if ($iv !== false && $cipher !== false && strlen($iv) === 16) {
                $plain = openssl_decrypt($cipher, 'AES-256-CBC', ENCRYPT_KEY, OPENSSL_RAW_DATA, $iv);
                if ($plain !== false)
                    return $plain;
            }
        }
    }
    return '';
}

// ============================================
// EMAIL HASH — for login lookup
// SHA-256 of lowercase email — consistent, not reversible
// Stored in email_hash column so we can find a user by email
// ============================================
function hashEmail($email)
{
    return hash('sha256', strtolower(trim($email)));
}

// ============================================
// PASSWORD — bcrypt (not reversible)
// ============================================
function hashPassword($pw)
{
    return password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]);
}
function verifyPassword($pw, $hash)
{
    return password_verify($pw, $hash);
}

function validatePassword($pw)
{
    if (strlen($pw) < 8)
        return 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Za-z]/', $pw))
        return 'Password must contain at least one letter.';
    if (!preg_match('/[0-9]/', $pw))
        return 'Password must contain at least one number.';
    return null;
}

// ============================================
// HELPERS
// ============================================
function clean($v)
{
    return htmlspecialchars(trim((string) $v), ENT_QUOTES, 'UTF-8');
}

function startSession()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
        session_start();
    }
}

function requireUser()
{
    startSession();
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/frontend/user/login.php');
        exit;
    }
}

function requireAdmin()
{
    startSession();
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . '/frontend/admin/login.php');
        exit;
    }
}
