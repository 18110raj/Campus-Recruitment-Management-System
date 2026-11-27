<?php
/** Admin-only account deletion endpoint; transactional cleanup and CSRF protection. */
if (session_status() !== PHP_SESSION_ACTIVE) { session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']); session_start(); }
if (($_SESSION['type']??'')!=='Admin' || empty($_SESSION['email'])) { http_response_code(403); exit('Admin login required.'); }
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST required.');}
if(empty($_SESSION['admin_csrf'])||!hash_equals($_SESSION['admin_csrf'],(string)($_POST['csrf_token']??''))){http_response_code(403);exit('Invalid request token.');}
$kind=(string)($_POST['kind']??'');$email=trim((string)($_POST['email']??''));if(!in_array($kind,['student','company'],true)||!filter_var($email,FILTER_VALIDATE_EMAIL)){http_response_code(400);exit('Invalid account.');}
require_once __DIR__.'/config/database.php';
try{$conn->begin_transaction();
 if($kind==='student'){
  $check=$conn->prepare('SELECT email FROM students WHERE email=? FOR UPDATE');$check->bind_param('s',$email);$check->execute();$check->store_result();if(!$check->num_rows){$check->close();$conn->rollback();header('Location: delete_student_a.php?error=notfound');exit;}$check->close();
  $del=$conn->prepare('DELETE FROM applications WHERE s_mail=?');$del->bind_param('s',$email);$del->execute();$del->close();$del=$conn->prepare('DELETE FROM students WHERE email=?');$del->bind_param('s',$email);$del->execute();$del->close();
 }else{
  $check=$conn->prepare('SELECT name FROM companys WHERE email=? FOR UPDATE');$check->bind_param('s',$email);$check->execute();$company=$check->get_result()->fetch_assoc();$check->close();if(!$company){$conn->rollback();header('Location: delete_company_a.php?error=notfound');exit;}
  $companyName=(string)$company['name'];$ids=[];$get=$conn->prepare('SELECT job_id FROM vacancy WHERE company_name=?');$get->bind_param('s',$companyName);$get->execute();$res=$get->get_result();while($r=$res->fetch_assoc())$ids[]=(int)$r['job_id'];$get->close();
  $del=$conn->prepare('DELETE FROM applications WHERE c_mail=?');$del->bind_param('s',$email);$del->execute();$del->close();
  if($ids){$delApp=$conn->prepare('DELETE FROM applications WHERE job_id=?');foreach($ids as $jobId){$delApp->bind_param('i',$jobId);$delApp->execute();}$delApp->close();}
  $del=$conn->prepare('DELETE FROM vacancy WHERE company_name=?');$del->bind_param('s',$companyName);$del->execute();$del->close();$del=$conn->prepare('DELETE FROM companys WHERE email=?');$del->bind_param('s',$email);$del->execute();$del->close();
 }
 $conn->commit();header('Location: '.($kind==='student'?'delete_student_a.php':'delete_company_a.php').'?deleted=1');exit;
}catch(Throwable $e){$conn->rollback();error_log('Admin delete failed: '.$e->getMessage());http_response_code(500);exit('Deletion failed. No changes were committed.');}
