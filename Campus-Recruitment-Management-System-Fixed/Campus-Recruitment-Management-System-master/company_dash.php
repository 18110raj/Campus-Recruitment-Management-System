<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (($_SESSION['type'] ?? '') !== 'Company' || empty($_SESSION['email'])) { header('Location: index.html'); exit; }
if (empty($_SESSION['delete_vacancy_csrf'])) { $_SESSION['delete_vacancy_csrf'] = bin2hex(random_bytes(32)); }
if (empty($_SESSION['update_application_csrf'])) { $_SESSION['update_application_csrf'] = bin2hex(random_bytes(32)); }
require_once __DIR__ . '/config/database.php';
?>
<html>
	<head>
		<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
		<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
  		<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
  		<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
		<link rel="stylesheet" href="CSS/modern-dashboard.css">
		<link href="https://gitcdn.github.io/bootstrap-toggle/2.2.2/css/bootstrap-toggle.min.css" rel="stylesheet">
        <script src="https://gitcdn.github.io/bootstrap-toggle/2.2.2/js/bootstrap-toggle.min.js"></script>

		<nav class="navbar navbar-fixed-top" id="top-nav">
			<div class="container-fluid">
				<div class="navbar-header">
					<a class="navbar-brand" style="font-family:Nova Square" href="#">Campus Recruitment System</a>
				</div>
				<ul id="list1" class="nav navbar-nav">
					<li class="active"><a href="index.html">Home</a></li>
					<li class="active"><a href="logout.php">Logout</a></li>
					<li class="active"><a href="delete_company.php">Delete Account</a></li>
				</ul>
			</div>
		</nav>
		
		<script>
async function showApplicant(email, jobId) {
  const profile=document.getElementById('display'), job=document.getElementById('dispjob');
  profile.innerHTML='<p>Loading profile…</p>'; job.innerHTML='<p>Loading job details…</p>';
  try {
    const [pr,jr]=await Promise.all([
      fetch('getstudent.php?email='+encodeURIComponent(email),{credentials:'same-origin'}),
      fetch('getjobdetails.php?job_id='+encodeURIComponent(jobId),{credentials:'same-origin'})
    ]);
    if(!pr.ok||!jr.ok) throw new Error('Request failed');
    profile.innerHTML=await pr.text(); job.innerHTML=await jr.text();
  } catch(e) { profile.innerHTML='<p class="text-danger">Unable to load student details.</p>'; job.innerHTML=''; }
}
(function(){const input=document.getElementById('applicant-search');const rows=document.querySelectorAll('#applicants-table tbody tr[data-search]');if(input)input.addEventListener('input',function(){const q=this.value.trim().toLowerCase();rows.forEach(r=>r.hidden=!r.dataset.search.includes(q));});})();
</script>
	</head>
	
	<body>
		<h2 align="center" style="font-family:Nova Square">COMPANY DASHBOARD</h2>
		<div class=" container-fluid" id="dash">
			<div class="row">
				<div class="col-sm-3" style= " margin:10px;" >
					<div class="well row" style="background-color: #AED4F1 ; height:auto; ">

					<img class="img-responsive " src="CSS/Image/c1.jpg" height="120px" width="120px" align="center" style="border-radius:50%"></img> 
					<br>
					<br>
					<?php
						// Session is initialized in the page preamble.
						$companyStmt = $conn->prepare('SELECT * FROM companys WHERE email = ? LIMIT 1');
							$companyStmt->bind_param('s', $_SESSION['email']);
							$companyStmt->execute();
							$result = $companyStmt->get_result();
							$row = $result->fetch_assoc();
							$companyStmt->close();
							if (!$row) { echo '<p>Company account not found. Please log in again.</p>'; exit; }
							$_SESSION['name'] = $row['name'];
						echo"  <div class=\"table-responsive table-bordered\" >            
						<table class=\"table table-hover\">
						  <tr>
							<th>Name</th>
							<td>".company_escape($row['name'])."</td>
							</tr>
						  <tr>
							<th>Email</th>
							<td>".company_escape($row['email'])."</td>

						  </tr>
						  <tr>
							<th>Contact No.</th>
							<td>".company_escape($row['phone'])."</td>

						  </tr>
						  <tr>
							<th>Location</th>
							<td>".company_escape($row['location'])."</td>
							</tr>
						  <tr>
							<th>C.E.O.</th>
							<td>".company_escape($row['ceo'])."</td>

						  </tr>
						  <tr>
							<th>C.T.O.</th>
							<td>".company_escape($row['cto'])."</td>

						  </tr>
						  
						  <tr>
							<th>H.R.</th>
							<td>".company_escape($row['hr'])."</td>
							</tr>

						</tbody>
					  </table>
					</div>";
					?>
				</div>
					<div class="well row" style="background-color: #AED4F1 ; height:auto;">
						<h3> Company jobs </h3>
						<?php

								$jobsStmt = $conn->prepare('SELECT job_id, job_title, salary, location FROM vacancy WHERE company_name = ? ORDER BY job_id DESC');
								$jobsStmt->bind_param('s', $_SESSION['name']);
								$jobsStmt->execute();
								$jobsResult = $jobsStmt->get_result();
								function company_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
								echo '<label for="vacancy-search" style="display:block;margin:10px 0 6px">Search your vacancies</label><input id="vacancy-search" class="form-control" type="search" placeholder="Search title, location or job ID" style="margin-bottom:12px">';
								echo '<div class="table-responsive table-bordered"><table id="company-vacancies" class="table table-hover"><thead><tr><th>Job Id</th><th>Job Title</th><th>Salary (LPA)</th><th>Location</th><th>Action</th></tr></thead><tbody>';
								while ($job = $jobsResult->fetch_assoc()) {
									$jobId = (int)$job['job_id'];
									$title = company_escape($job['job_title']); $location = company_escape($job['location']); $salary = company_escape($job['salary']);
									$searchText = strtolower($jobId . ' ' . $job['job_title'] . ' ' . $job['location']);
									echo '<tr data-search="' . company_escape($searchText) . '"><td>' . $jobId . '</td><td>' . $title . '</td><td>' . $salary . '</td><td>' . $location . '</td><td><form action="deleteVacancy.php" method="POST"><input type="hidden" name="csrf_token" value="' . company_escape($_SESSION['delete_vacancy_csrf']) . '"><input type="hidden" name="job_id" value="' . $jobId . '"><button class="btn btn-danger btn-sm" type="submit" aria-label="Delete job ' . $jobId . '" onclick="return confirm(\'Delete this vacancy?\')">Delete</button></form></td></tr>';
								}
								if ($jobsResult->num_rows === 0) echo '<tr><td colspan="5">You have not posted any vacancies yet.</td></tr>';
								echo '</tbody></table></div>';
								$jobsStmt->close();
								?>
								<script>
								(function(){const input=document.getElementById('vacancy-search');const rows=document.querySelectorAll('#company-vacancies tbody tr[data-search]');if(!input)return;input.addEventListener('input',function(){const q=this.value.trim().toLowerCase();rows.forEach(row=>row.hidden=!row.dataset.search.includes(q));});})();
								</script>
								<a href="vacancy.php" style="color : black">CREATE VACANCY</a>
					</div>
				</div>
				<div class="well col-sm-4" style="background-color:#AED4F1; height:auto; margin:10px;">
					<h3>DETAILS ABOUT THE STUDENT</h3>
					<div id="display">
						<img class="img-responsive " src="CSS/Image/c1.jpg" height="120px" width="120px" align="center" style="border-radius:50%"></img>
						<div class="table-responsive table-bordered" >            
							<table class="table table-hover">
							  <tr>
								<th>Name</th>
								<td>---</td>
							  </tr>
							  <tr>
								<th>Email</th>
								<td>---</td>

							  </tr>
							  <tr>
								<th>Date of Birth</th>
								<td>---</td>

							  </tr>
							  <tr>
								<th>Branch</th>
								<td>---</td>
								</tr>
							  <tr>
								<th>Year of Passing out</th>
								<td>---</td>

							  </tr>
							  <tr>
								<th>CPI</th>
								<td>---</td>

							  </tr>
							  
							  <tr>
								<th>12th Percentage</th>
								<td>---</td>
								</tr>
							  <tr>
								<th>10th Percentage</th>
								<td>---</td>

							  </tr>
							  <tr>
								<th>Contact No.</th>
								<td>---</td>

							  </tr>
							  
							  <tr>
								<th>Course</th>
								<td>---</td>
							  </tr>

							</table>
						</div>
					</div>
					<div id="dispjob">
					</div>
					
					
					  
				  
				</div>
				<div class="well col-sm-4" style="background-color:#AED4F1; height:auto; margin:10px;">
					<h2>Applicant management</h2>
					<p>Review student profiles and update application decisions.</p>
<?php if(($_GET['status']??'')==='updated'): ?><div class="alert alert-success" role="status">Application status updated.</div><?php endif; ?>
					<div id="sapp">
					<?php
					 $applicationsStmt = $conn->prepare('SELECT A.app_id,A.s_mail,A.job_id,A.status,S.name AS student_name,V.job_title FROM applications A LEFT JOIN students S ON S.email=A.s_mail LEFT JOIN vacancy V ON V.job_id=A.job_id WHERE A.c_mail=? ORDER BY A.app_id DESC');
$applicationsStmt->bind_param('s', $_SESSION['email']);
$applicationsStmt->execute();
$appResult=$applicationsStmt->get_result();
echo '<label for="applicant-search" style="display:block;margin:10px 0 6px">Search applicants</label><input id="applicant-search" class="form-control" type="search" placeholder="Name, email, job title or application ID" style="margin-bottom:12px">';
echo '<div class="table-responsive"><table id="applicants-table" class="table table-hover"><thead><tr><th>Application</th><th>Student</th><th>Job</th><th>Status</th><th>Manage</th></tr></thead><tbody>';
while($app=$appResult->fetch_assoc()){
  $appId=(int)$app['app_id']; $jobId=(int)$app['job_id']; $mail=(string)$app['s_mail']; $name=(string)($app['student_name']??'Student'); $title=(string)($app['job_title']??('Job #'.$jobId)); $status=(int)$app['status'];
  $statusLabel=$status===1?'Accepted':($status===-1?'Rejected':'Pending'); $search=company_escape(strtolower($appId.' '.$mail.' '.$name.' '.$title));
  $emailJson=htmlspecialchars(json_encode($mail,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT),ENT_QUOTES,'UTF-8');
  echo '<tr data-search="'.$search.'"><td>#'.$appId.'</td><td>'.company_escape($name).'<br><small>'.company_escape($mail).'</small></td><td>'.company_escape($title).' (#'.$jobId.')</td><td><span class="label '.($status===1?'label-success':($status===-1?'label-danger':'label-warning')).'">'.$statusLabel.'</span></td><td><button type="button" class="btn btn-info btn-xs" onclick="showApplicant('.$emailJson.','.$jobId.')">Profile</button> <form action="updateStatus.php" method="POST" style="display:inline-flex;gap:4px;align-items:center"><input type="hidden" name="csrf_token" value="'.company_escape($_SESSION['update_application_csrf']).'"><input type="hidden" name="app_id" value="'.$appId.'"><select class="form-control input-sm" name="status" aria-label="Status for application '.$appId.'"><option value="0"'.($status===0?' selected':'').'>Pending</option><option value="1"'.($status===1?' selected':'').'>Accept</option><option value="-1"'.($status===-1?' selected':'').'>Reject</option></select><button class="btn btn-primary btn-xs" type="submit">Save</button></form></td></tr>';
}
if($appResult->num_rows===0)echo '<tr><td colspan="5">No applicants yet. Applications will appear here.</td></tr>';
echo '</tbody></table></div>';
$applicationsStmt->close();
?>
					  </div>
				</div>
			</div>
			
		</div>
	<script src="JS/modern-dashboard.js"></script>
</body>

	<footer>
		<nav class="navbar navbad-default" id="bottom-nav">
			<div class="container-fluid">
				<div id="col1" >
					<ul id="blist1">
						<li><a href='#'>About Us</a></li>
						<li><a href='#'>FAQs</a></li>
						<li><a href='#'>Contact Us</a></li>
					</ul>
				</div>
				
				<div id="col2" >
					<ul id="blist1">
						<li><a href='#'>Privacy Policy</a></li>
						<li><a href='#'>Legal</a></li>
						<li><a href='#'>Work With Us</a></li>
					</ul>
				</div>
				
				<div id="col3" class=" container-fluid">
				
					<ul id="blist3" >
						<li><i class="fa fa-facebook fa-2x" ><a href='#'></a></i></li>
						<li><i class="fa fa-twitter fa-2x"><a href='#'></a></i></li>
						<li><i class="fa fa-instagram fa-2x"><a href='#'></a></i></li>
						<li><i class="fa fa-linkedin fa-2x"><a href='#'></a></i></li>
					</ul>
					<ul>
					<!--<p id="lic">site design / logo (c) Company_Name Inc.<br> licensed under Company_Name inc. </p>-->
					<li id="blist4">site design / logo (c) Company_Name Inc.<br> licensed under Company_Name inc.</li>
					</ul>
				</div>
			</div>
		</nav>
	</footer>
</html>