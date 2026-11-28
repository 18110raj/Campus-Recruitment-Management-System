<?php
/** Company-authenticated job details; only jobs belonging to the company are visible. */
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(($_SESSION['type']??'')!=='Company'||empty($_SESSION['email'])){http_response_code(403);exit('Company login required.');}
$id=filter_var($_GET['job_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id){http_response_code(400);exit('Invalid vacancy ID.');}
require_once __DIR__.'/config/database.php';
$stmt=$conn->prepare('SELECT job_id,job_title,salary,location,deadline,degree,year,cpi,`12p`,`10p`,bond,age FROM vacancy WHERE job_id=? AND company_name=(SELECT name FROM companys WHERE email=? LIMIT 1) LIMIT 1');$stmt->bind_param('is',$id,$_SESSION['email']);$stmt->execute();$job=$stmt->get_result()->fetch_assoc();$stmt->close();if(!$job){http_response_code(404);exit('Vacancy not found for this company.');}
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
echo '<section><h3>Vacancy details</h3><div class="table-responsive"><table class="table table-bordered"><tbody>';
foreach(['Job ID'=>'job_id','Title'=>'job_title','Salary (LPA)'=>'salary','Location'=>'location','Deadline'=>'deadline','Degree'=>'degree','Passing year'=>'year','Minimum CPI'=>'cpi','12th minimum'=>'12p','10th minimum'=>'10p','Bond'=>'bond','Maximum age'=>'age'] as $label=>$key)echo '<tr><th>'.e($label).'</th><td>'.e($job[$key]??'—').'</td></tr>';
echo '</tbody></table></div></section>';
