<?php
/** Secure student job application endpoint; POST only and eligibility is rechecked server-side. */
if (session_status() !== PHP_SESSION_ACTIVE) { session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']); session_start(); }
function app_redirect(string $state): void { header('Location: student_dash.php?application='.rawurlencode($state)); exit; }
if (($_SESSION['type']??'')!=='Student' || empty($_SESSION['email'])) { header('Location: index.html'); exit; }
if ($_SERVER['REQUEST_METHOD']!=='POST' || !hash_equals((string)($_SESSION['student_apply_csrf']??''),(string)($_POST['csrf_token']??''))) { http_response_code(400); app_redirect('error'); }
$jobId=filter_var($_POST['job_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]); if(!$jobId) app_redirect('error');
require_once __DIR__.'/config/database.php'; $email=(string)$_SESSION['email'];
$stu=$conn->prepare('SELECT * FROM students WHERE email=? LIMIT 1');$stu->bind_param('s',$email);$stu->execute();$student=$stu->get_result()->fetch_assoc();$stu->close();
$jobStmt=$conn->prepare('SELECT * FROM vacancy WHERE job_id=? LIMIT 1');$jobStmt->bind_param('i',$jobId);$jobStmt->execute();$job=$jobStmt->get_result()->fetch_assoc();$jobStmt->close();if(!$student||!$job) app_redirect('error');
$deadline=(string)($job['deadline']??'');if($deadline!==''&&$deadline!=='0000-00-00'&&$deadline<date('Y-m-d')) app_redirect('error');
$eligible=trim((string)($student['degree']??''))===trim((string)($job['degree_e']??''))&&(float)($student['cpi']??0)>=(float)($job['cpi_e']??0)&&(int)($student['year']??0)>=(int)($job['year_e']??0)&&(float)($student['12p']??0)>=(float)($job['12p_e']??0)&&(float)($student['10p']??0)>=(float)($job['10p_e']??0);if(!$eligible) app_redirect('error');
$duplicate=$conn->prepare('SELECT app_id FROM applications WHERE job_id=? AND s_mail=? LIMIT 1');$duplicate->bind_param('is',$jobId,$email);$duplicate->execute();$duplicate->store_result();if($duplicate->num_rows){$duplicate->close();app_redirect('already');}$duplicate->close();
$companyEmailStmt=$conn->prepare('SELECT email FROM companys WHERE name=? LIMIT 1');$companyName=(string)$job['company_name'];$companyEmailStmt->bind_param('s',$companyName);$companyEmailStmt->execute();$company=$companyEmailStmt->get_result()->fetch_assoc();$companyEmailStmt->close();if(!$company) app_redirect('error');
$status=0;$insert=$conn->prepare('INSERT INTO applications (job_id,s_mail,c_mail,status) VALUES (?,?,?,?)');$companyEmail=(string)$company['email'];$insert->bind_param('issi',$jobId,$email,$companyEmail,$status);try{$insert->execute();$insert->close();app_redirect('success');}catch(mysqli_sql_exception $e){error_log('Application submission error: '.$e->getMessage());$insert->close();app_redirect('error');}
