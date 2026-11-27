<?php
/** Authenticated company can view only student profiles who applied to its jobs. */
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(($_SESSION['type']??'')!=='Company'||empty($_SESSION['email'])){http_response_code(403);exit('Company login required.');}
$email=filter_var($_GET['email']??'',FILTER_VALIDATE_EMAIL);if(!$email){http_response_code(400);exit('Invalid student email.');}
require_once __DIR__.'/config/database.php';
$auth=$conn->prepare('SELECT app_id FROM applications WHERE s_mail=? AND c_mail=? LIMIT 1');$auth->bind_param('ss',$email,$_SESSION['email']);$auth->execute();$auth->store_result();if(!$auth->num_rows){$auth->close();http_response_code(404);exit('Applicant not found.');}$auth->close();
$stmt=$conn->prepare('SELECT name,email,dob,branch,year,cpi,`12p`,`10p`,phone,degree FROM students WHERE email=? LIMIT 1');$stmt->bind_param('s',$email);$stmt->execute();$student=$stmt->get_result()->fetch_assoc();$stmt->close();if(!$student){http_response_code(404);exit('Student profile unavailable.');}
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
echo '<section class="applicant-profile"><h3>Student profile</h3><div class="table-responsive"><table class="table table-bordered"><tbody>';
$fields=['Name'=>'name','Email'=>'email','Date of birth'=>'dob','Branch'=>'branch','Passing year'=>'year','CPI'=>'cpi','12th percentage'=>'12p','10th percentage'=>'10p','Phone'=>'phone','Degree'=>'degree'];
foreach($fields as $label=>$key)echo '<tr><th>'.e($label).'</th><td>'.e($student[$key]??'—').'</td></tr>';
echo '</tbody></table></div></section>';
