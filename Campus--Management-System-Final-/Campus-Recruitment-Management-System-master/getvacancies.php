<?php
/** Legacy company vacancy AJAX list, parameterized and escaped. */
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(($_SESSION['type']??'')!=='Student'||empty($_SESSION['email'])){http_response_code(403);exit('Please log in as a student.');}
require_once __DIR__.'/config/database.php';$companyName=trim((string)($_GET['name']??''));if($companyName===''||mb_strlen($companyName)>150){http_response_code(400);exit('Invalid company.');}
$jobs=$conn->prepare('SELECT * FROM vacancy WHERE company_name=? ORDER BY job_id DESC');$jobs->bind_param('s',$companyName);$jobs->execute();$result=$jobs->get_result();
function gv_e($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
echo '<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Job title</th><th>Salary (LPA)</th><th>Location</th><th>Application</th></tr></thead><tbody>';
while($job=$result->fetch_assoc()){$id=(int)$job['job_id'];$applied=$conn->prepare('SELECT status FROM applications WHERE s_mail=? AND job_id=? LIMIT 1');$applied->bind_param('si',$_SESSION['email'],$id);$applied->execute();$status=$applied->get_result()->fetch_assoc();$applied->close();$label=$status?('Status: '.((int)$status['status']===0?'Pending':((int)$status['status']===1?'Accepted':'Rejected'))):'View eligibility in dashboard';echo '<tr><td>'.gv_e($job['job_title']).'</td><td>'.gv_e($job['salary']).'</td><td>'.gv_e($job['location']).'</td><td>'.gv_e($label).'</td></tr>';}
echo '</tbody></table></div>'; $jobs->close();
