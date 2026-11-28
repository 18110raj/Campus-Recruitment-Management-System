<?php
/** Legacy AJAX eligibility endpoint, secured to the active student's own session. */
if(session_status()!==PHP_SESSION_ACTIVE) session_start();
if(($_SESSION['type']??'')!=='Student'||empty($_SESSION['email'])){http_response_code(403);exit('Please log in as a student.');}
require_once __DIR__.'/config/database.php';
$jobId=filter_var($_GET['job_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$jobId){http_response_code(400);exit('Invalid vacancy ID.');}
$studentStmt=$conn->prepare('SELECT * FROM students WHERE email=? LIMIT 1');$studentStmt->bind_param('s',$_SESSION['email']);$studentStmt->execute();$student=$studentStmt->get_result()->fetch_assoc();$studentStmt->close();
$jobStmt=$conn->prepare('SELECT * FROM vacancy WHERE job_id=? LIMIT 1');$jobStmt->bind_param('i',$jobId);$jobStmt->execute();$job=$jobStmt->get_result()->fetch_assoc();$jobStmt->close();if(!$student||!$job){http_response_code(404);exit('Student or vacancy not found.');}
$checks=['Degree'=>trim((string)$student['degree'])===trim((string)$job['degree_e']),'CPI / CGPA'=>(float)$student['cpi']>=(float)$job['cpi_e'],'Passing year'=>(int)$student['year']>=(int)$job['year_e'],'12th percentage'=>(float)$student['12p']>=(float)$job['12p_e'],'10th percentage'=>(float)$student['10p']>=(float)$job['10p_e']];
$deadline=(string)($job['deadline']??'');if($deadline!==''&&$deadline!=='0000-00-00')$checks['Deadline']=$deadline>=date('Y-m-d');
foreach($checks as $label=>$pass)echo '<p>'.htmlspecialchars($label,ENT_QUOTES,'UTF-8').': '.($pass?'✓ Passed':'✗ Not met').'</p>';
echo '<strong>'.(in_array(false,$checks,true)?'Eligibility requirements not met.':'You appear eligible. Apply through your student dashboard.').'</strong>';
