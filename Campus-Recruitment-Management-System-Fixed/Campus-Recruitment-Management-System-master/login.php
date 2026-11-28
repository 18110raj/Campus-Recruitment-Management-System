<?php
/** Modernized login handler: prepared statements, session hardening, and hash migration. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    ]);
    session_start();
}
require_once __DIR__ . '/config/database.php';

function login_redirect(string $message, string $destination = 'index.html'): void {
    $safeMessage = json_encode($message, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    $safeDestination = json_encode($destination, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Login</title>';
    echo '<script>alert(' . $safeMessage . ');window.location.href=' . $safeDestination . ';</script>';
    echo '<noscript><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p><a href="' . htmlspecialchars($destination, ENT_QUOTES, 'UTF-8') . '">Continue</a></noscript></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

$email = trim((string)($_POST['uname'] ?? ''));
$password = (string)($_POST['pwd'] ?? '');
$type = (string)($_POST['type'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || !in_array($type, ['Student', 'Company', 'Admin'], true)) {
    login_redirect('Please enter a valid email, password, and account type.');
}

// Admin login uses a password hash stored in config/admin.php; never store the password itself.
if ($type === 'Admin') {
    $adminConfigPath = __DIR__ . '/config/admin.php';
    $adminConfig = is_file($adminConfigPath) ? require $adminConfigPath : [];
    $adminEmail = (string)($adminConfig['email'] ?? '');
    $adminPasswordHash = (string)($adminConfig['password_hash'] ?? '');
    if ($adminEmail !== '' && $adminPasswordHash !== '' && hash_equals(strtolower($adminEmail), strtolower($email)) && password_verify($password, $adminPasswordHash)) {
        session_regenerate_id(true);
        $_SESSION['email'] = $adminEmail;
        $_SESSION['type'] = 'Admin';
        header('Location: admin_dash.php');
        exit;
    }
    login_redirect('Admin credentials are incorrect or not configured.');
}

$table = ($type === 'Student') ? 'students' : 'companys';
$stmt = $conn->prepare("SELECT pwd FROM {$table} WHERE email = ? LIMIT 1");
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    login_redirect('Account not found. Please check your email or register.');
}

$storedPassword = (string)$user['pwd'];
$isHash = password_get_info($storedPassword)['algo'] !== null;
$validPassword = $isHash ? password_verify($password, $storedPassword) : hash_equals($storedPassword, $password);

if (!$validPassword) {
    login_redirect('Incorrect password. Please try again.');
}

// Automatically migrate older plaintext passwords to modern hashes after a successful login.
if (!$isHash) {
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $update = $conn->prepare("UPDATE {$table} SET pwd = ? WHERE email = ?");
    $update->bind_param('ss', $newHash, $email);
    $update->execute();
    $update->close();
}

session_regenerate_id(true);
$_SESSION['email'] = $email;
$_SESSION['type'] = $type;
header('Location: ' . (($type === 'Student') ? 'student_dash.php' : 'company_dash.php'));
exit;
