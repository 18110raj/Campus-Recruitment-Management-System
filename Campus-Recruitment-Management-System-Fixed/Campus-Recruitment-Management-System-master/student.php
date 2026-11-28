<?php
/** Student registration: validation, duplicate checks, prepared INSERT and hashed passwords. */
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once __DIR__ . '/config/database.php';
function registration_message(string $message, bool $success = false): void {
    $msg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $title = $success ? 'Registration successful' : 'Registration needs attention';
    $link = $success ? 'index.html' : 'register.php';
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $title . '</title><body style="font-family:system-ui;background:#f3f6fb;display:grid;min-height:100vh;place-items:center"><main style="background:white;padding:2rem;border-radius:18px;max-width:520px;margin:1rem;box-shadow:0 15px 45px #1d355710"><h1>' . $title . '</h1><p>' . $msg . '</p><a href="' . $link . '">Continue</a></main></body></html>'; exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: register.php'); exit; }
if (!hash_equals((string)($_SESSION['registration_csrf'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) registration_message('Your form session expired. Please reload the registration page and try again.');
$name=trim((string)($_POST['name']??'')); $email=trim((string)($_POST['email']??'')); $dob=(string)($_POST['dob']??''); $branch=(string)($_POST['branch']??''); $year=(int)($_POST['year']??0); $cpi=(float)($_POST['cpi']??-1); $twp=(float)($_POST['12p']??-1); $tenp=(float)($_POST['10p']??-1); $password=(string)($_POST['pwd']??''); $phone=trim((string)($_POST['phone']??'')); $degree=(string)($_POST['degree']??'');
$branches=['CSE','IT','ECE','MEE','MSME','CHE']; $degrees=['B.Tech','M.Tech','B.E','M.E','BCA','MCA','MSC'];
$date=DateTime::createFromFormat('Y-m-d',$dob);
if ($name==='' || mb_strlen($name)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || !$date || $date->format('Y-m-d')!==$dob || $dob>date('Y-m-d') || !in_array($branch,$branches,true) || $year<2000 || $year>2100 || $cpi<0 || $cpi>10 || $twp<0 || $twp>100 || $tenp<0 || $tenp>100 || strlen($password)<8 || strlen($password)>200 || !preg_match('/^[0-9+() -]{7,20}$/',$phone) || !in_array($degree,$degrees,true)) registration_message('Please check all fields. Password must be at least 8 characters and marks must be within valid ranges.');
$check=$conn->prepare('SELECT email FROM students WHERE email=? LIMIT 1'); $check->bind_param('s',$email); $check->execute(); $check->store_result(); if($check->num_rows>0){$check->close();registration_message('An account with this email already exists. Try logging in.');} $check->close();
$hash=password_hash($password,PASSWORD_DEFAULT);
// Legacy schema uses positional columns; retain its 12-value order for compatibility.
$sql='INSERT INTO students (name,email,dob,branch,year,cpi,`12p`,`10p`,pwd,phone,degree,extra) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'; $stmt=$conn->prepare($sql);
$blank=' '; $stmt->bind_param('ssssidddssss',$name,$email,$dob,$branch,$year,$cpi,$twp,$tenp,$hash,$phone,$degree,$blank);
try { $stmt->execute(); $stmt->close(); registration_message('Your student account has been created. You can now log in.',true); }
catch(mysqli_sql_exception $e){error_log('Student registration failure: '.$e->getMessage());registration_message('Registration could not be completed. Please check the database structure or try again later.');}
