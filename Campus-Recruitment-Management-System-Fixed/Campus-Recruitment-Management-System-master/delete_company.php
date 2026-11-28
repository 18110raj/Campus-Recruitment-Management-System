<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (($_SESSION['type'] ?? '') !== 'Company' || empty($_SESSION['email'])) { header('Location: index.html'); exit; }
require_once __DIR__ . '/config/database.php';
$message='';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password=(string)($_POST['pwd'] ?? '');
    $stmt=$conn->prepare('SELECT pwd,name FROM companys WHERE email=? LIMIT 1'); $stmt->bind_param('s',$_SESSION['email']); $stmt->execute();
    $row=$stmt->get_result()->fetch_assoc(); $stmt->close();
    $valid=$row && (password_verify($password,(string)$row['pwd']) || hash_equals((string)$row['pwd'],$password));
    if(!$valid){$message='Incorrect password.';} else {
        $conn->begin_transaction();
        try {
            $del=$conn->prepare('DELETE FROM applications WHERE c_mail=?'); $del->bind_param('s',$_SESSION['email']); $del->execute(); $del->close();
            $del=$conn->prepare('DELETE FROM vacancy WHERE company_name=?'); $del->bind_param('s',$row['name']); $del->execute(); $del->close();
            $del=$conn->prepare('DELETE FROM companys WHERE email=?'); $del->bind_param('s',$_SESSION['email']); $del->execute(); $del->close();
            $conn->commit(); $_SESSION=[]; session_destroy();
            echo '<!doctype html><html><body><script>alert("Company account deleted successfully.");window.location.href="index.html";</script></body></html>'; exit;
        } catch(Throwable $e){$conn->rollback();error_log('Company deletion failed: '.$e->getMessage());$message='Account could not be deleted. No changes were committed.';}
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Delete company account</title><link rel="stylesheet" href="CSS/modern.css"></head><body><main style="max-width:520px;margin:80px auto;padding:28px;background:#fff;border-radius:18px;box-shadow:0 15px 45px #1d355710"><h1>Delete company account</h1><p>Enter your current password to permanently remove your company account, vacancies and related applications.</p><?php if($message): ?><p style="color:#b42318"><?=htmlspecialchars($message,ENT_QUOTES,'UTF-8')?></p><?php endif; ?><form method="post"><label>Password</label><input name="pwd" type="password" required style="display:block;width:100%;box-sizing:border-box;padding:12px;margin:8px 0 16px"><button type="submit" style="padding:11px 16px">Delete account</button> <a href="company_dash.php">Cancel</a></form></main></body></html>
