<?php
/** Company registration with server-side validation and safe database writes. */
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once __DIR__ . '/config/database.php';
function company_message(string $message, bool $success = false): void {
    $msg=htmlspecialchars($message,ENT_QUOTES,'UTF-8'); $dest=$success?'index.html':'company_register.php'; $title=$success?'Registration successful':'Registration needs attention';
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.$title.'</title><body style="font-family:system-ui;background:#f3f6fb;display:grid;min-height:100vh;place-items:center"><main style="background:white;padding:2rem;border-radius:18px;max-width:520px;margin:1rem;box-shadow:0 15px 45px #1d355710"><h1>'.$title.'</h1><p>'.$msg.'</p><a href="'.$dest.'">Continue</a></main></body></html>'; exit;
}
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: company_register.php');exit;}
if(!hash_equals((string)($_SESSION['registration_csrf']??''),(string)($_POST['csrf_token']??''))) company_message('Your form session expired. Please reload the page and try again.');
$name=trim((string)($_POST['name']??'')); $email=trim((string)($_POST['email']??'')); $password=(string)($_POST['pwd']??''); $phone=trim((string)($_POST['phone']??'')); $location=trim((string)($_POST['location']??'')); $ceo=trim((string)($_POST['ceo']??'')); $cto=trim((string)($_POST['cto']??'')); $hr=trim((string)($_POST['hr']??'')); $worth=(float)($_POST['worth']??-1); $found=trim((string)($_POST['found']??'')); $founder=trim((string)($_POST['founder']??''));
if($name===''||mb_strlen($name)>150||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190||strlen($password)<8||strlen($password)>200||!preg_match('/^[0-9+() -]{7,20}$/',$phone)||$location===''||$ceo===''||$cto===''||$hr===''||$worth<0||$worth>999999999||$found===''||$founder==='') company_message('Please complete all fields correctly. Password must contain at least 8 characters; net worth must be a non-negative number.');
$check=$conn->prepare('SELECT email FROM companys WHERE email=? LIMIT 1');$check->bind_param('s',$email);$check->execute();$check->store_result();if($check->num_rows>0){$check->close();company_message('A company account with this email already exists. Try logging in.');}$check->close();
$hash=password_hash($password,PASSWORD_DEFAULT);$blank=' ';
// Legacy schema uses positional columns; keep the original 12-value order.
$stmt=$conn->prepare('INSERT INTO companys (name,email,pwd,phone,location,ceo,cto,hr,worth,found,founder,extra) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');$stmt->bind_param('ssssssssdsss',$name,$email,$hash,$phone,$location,$ceo,$cto,$hr,$worth,$found,$founder,$blank);
try{$stmt->execute();$stmt->close();company_message('Your company account has been created. You can now log in.',true);}catch(mysqli_sql_exception $e){error_log('Company registration failure: '.$e->getMessage());company_message('Registration could not be completed. Please check the database structure or try again later.');}
