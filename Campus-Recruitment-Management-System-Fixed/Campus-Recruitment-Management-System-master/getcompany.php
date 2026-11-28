<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (($_SESSION['type'] ?? '') !== 'Student' || empty($_SESSION['email'])) { http_response_code(403); exit('Please log in as a student.'); }
require_once __DIR__ . '/config/database.php';
$email=filter_var($_GET['email'] ?? '', FILTER_VALIDATE_EMAIL);
if(!$email){http_response_code(400);exit('Invalid company email.');}
$stmt=$conn->prepare('SELECT name,email,phone,location,ceo,cto,hr,worth,found,founder FROM companys WHERE email=? LIMIT 1');
$stmt->bind_param('s',$email);$stmt->execute();$row=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$row){http_response_code(404);exit('Company not found.');}
function gc_e($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
echo '<section class="company-profile"><h3>Company profile</h3><div class="table-responsive"><table class="table table-bordered"><tbody>';
$fields=['Name'=>'name','Email'=>'email','Phone'=>'phone','Location'=>'location','C.E.O'=>'ceo','C.T.O.'=>'cto','H.R.'=>'hr','Net Worth'=>'worth','Founded on'=>'found','Founder'=>'founder'];
foreach($fields as $label=>$key) echo '<tr><th>'.gc_e($label).'</th><td>'.gc_e($row[$key]??'—').'</td></tr>';
echo '</tbody></table></div></section>';
