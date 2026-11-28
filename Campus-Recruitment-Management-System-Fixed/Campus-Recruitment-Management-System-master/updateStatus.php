<?php
/** Company-owned application status update; POST, CSRF and ownership are required. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
    session_start();
}
if (($_SESSION['type'] ?? '') !== 'Company' || empty($_SESSION['email'])) { http_response_code(403); exit('Company login required.'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST required.'); }
if (empty($_SESSION['update_application_csrf']) || !hash_equals($_SESSION['update_application_csrf'], (string)($_POST['csrf_token'] ?? ''))) { http_response_code(403); exit('Invalid request token.'); }
$appId=filter_var($_POST['app_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$status=filter_var($_POST['status'] ?? null,FILTER_VALIDATE_INT);
if (!$appId || !in_array($status,[0,1,-1],true)) { http_response_code(400); exit('Invalid application or status.'); }
require_once __DIR__.'/config/database.php';
$stmt=$conn->prepare('UPDATE applications SET status=? WHERE app_id=? AND c_mail=?');
$stmt->bind_param('iis',$status,$appId,$_SESSION['email']);
$stmt->execute();
if($stmt->affected_rows===0){
    $check=$conn->prepare('SELECT app_id FROM applications WHERE app_id=? AND c_mail=?');
    $check->bind_param('is',$appId,$_SESSION['email']);$check->execute();$check->store_result();
    if($check->num_rows===0){$check->close();http_response_code(404);exit('Application not found for this company.');}
    $check->close();
}
$stmt->close();
header('Location: company_dash.php?status=updated');exit;
