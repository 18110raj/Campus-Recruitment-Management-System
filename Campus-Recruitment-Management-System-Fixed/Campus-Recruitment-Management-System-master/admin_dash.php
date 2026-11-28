<?php
/** Admin dashboard: session-gated analytics, reports and safe admin actions. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
    session_start();
}
if (($_SESSION['type'] ?? '') !== 'Admin' || empty($_SESSION['email'])) { http_response_code(403); header('Location: index.html'); exit; }
require_once __DIR__ . '/config/database.php';
if (empty($_SESSION['admin_csrf'])) $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function count_query(mysqli $conn, string $sql): int { $res=$conn->query($sql); $row=$res->fetch_row(); return (int)($row[0] ?? 0); }
$stats = [
 'students'=>count_query($conn,'SELECT COUNT(*) FROM students'),
 'companies'=>count_query($conn,'SELECT COUNT(*) FROM companys'),
 'vacancies'=>count_query($conn,'SELECT COUNT(*) FROM vacancy'),
 'applications'=>count_query($conn,'SELECT COUNT(*) FROM applications'),
 'accepted'=>count_query($conn,'SELECT COUNT(*) FROM applications WHERE status=1'),
 'pending'=>count_query($conn,'SELECT COUNT(*) FROM applications WHERE status=0'),
 'rejected'=>count_query($conn,'SELECT COUNT(*) FROM applications WHERE status=-1'),
 'placed_students'=>count_query($conn,'SELECT COUNT(DISTINCT s.email) FROM students s INNER JOIN applications a ON a.s_mail=s.email WHERE a.status=1')
];
$report=(string)($_GET['report']??''); $allowed=['students','companies','vacancies','applications','placed']; if(!in_array($report,$allowed,true)) $report='';
$rows=[];
if($report==='students') { $res=$conn->query('SELECT name,email,phone,dob,degree,branch,year,cpi,`12p`,`10p` FROM students ORDER BY name'); while($r=$res->fetch_assoc())$rows[]=$r; }
elseif($report==='companies') { $res=$conn->query('SELECT name,email,phone,location,ceo,found FROM companys ORDER BY name'); while($r=$res->fetch_assoc())$rows[]=$r; }
elseif($report==='vacancies') { $res=$conn->query('SELECT job_id,company_name,job_title,salary,location,deadline FROM vacancy ORDER BY job_id DESC'); while($r=$res->fetch_assoc())$rows[]=$r; }
elseif($report==='applications' || $report==='placed') { $sql='SELECT a.app_id,a.s_mail,a.c_mail,a.status,v.job_title,v.company_name,v.location,s.name AS student_name FROM applications a LEFT JOIN students s ON s.email=a.s_mail LEFT JOIN vacancy v ON v.job_id=a.job_id'; if($report==='placed')$sql.=' WHERE a.status=1'; $sql.=' ORDER BY a.app_id DESC'; $res=$conn->query($sql); while($r=$res->fetch_assoc())$rows[]=$r; }
$labels=['students'=>'Registered Students','companies'=>'Registered Companies','vacancies'=>'Vacancies','applications'=>'All Applications','placed'=>'Placed Applications'];
$statusText=static function($v){return $v==1?'Accepted':($v==-1?'Rejected':'Pending');};
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Dashboard | CampusConnect</title><link rel="stylesheet" href="CSS/modern-dashboard.css"><style>
:root{--ink:#14243b;--muted:#65748b;--line:#e5ebf3;--blue:#3569e8;--bg:#f4f7fc;--card:#fff}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.5 system-ui,-apple-system,Segoe UI,Roboto,sans-serif}.admin-wrap{max-width:1440px;margin:auto;padding:28px 24px 60px}.topbar{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:26px}.brand{font-weight:800;font-size:1.15rem}.topbar nav{display:flex;gap:10px;align-items:center}.btn{border:0;border-radius:10px;padding:10px 15px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block}.btn-primary{background:var(--blue);color:white}.btn-soft{background:#eaf0ff;color:#214fc1}.btn-danger{background:#fff0f0;color:#b42318}.hero{background:linear-gradient(120deg,#153c87,#4977f2);color:#fff;border-radius:22px;padding:26px 30px;margin-bottom:22px}.hero h1{margin:0 0 5px;font-size:clamp(1.5rem,3vw,2rem)}.hero p{margin:0;color:#dbe6ff}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:18px}.metric{background:var(--card);border:1px solid var(--line);border-radius:17px;padding:18px;box-shadow:0 5px 18px #172e5010}.metric small{color:var(--muted);font-weight:700}.metric strong{display:block;font-size:1.85rem;margin:6px 0}.metric .sub{color:var(--muted);font-size:.9rem}.section{background:#fff;border:1px solid var(--line);border-radius:18px;padding:20px;margin:18px 0}.section-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.section h2{margin:0 0 12px;font-size:1.2rem}.quicklinks{display:flex;flex-wrap:wrap;gap:9px}.report-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px}.report-link{border:1px solid var(--line);border-radius:12px;padding:13px;text-decoration:none;color:var(--ink);background:#fbfcff;font-weight:700}.report-link:hover{border-color:var(--blue);background:#f1f5ff}.table-tools{display:flex;gap:10px;align-items:center;margin:14px 0}.table-tools input{flex:1;min-width:160px;padding:10px 12px;border:1px solid var(--line);border-radius:10px}.table-wrap{overflow:auto;border:1px solid var(--line);border-radius:12px}table{width:100%;border-collapse:collapse;min-width:720px}th,td{text-align:left;padding:11px 12px;border-bottom:1px solid var(--line);white-space:nowrap}th{background:#f7f9fd;color:#526178;font-size:.85rem}tbody tr:hover{background:#f9fbff}.status{border-radius:999px;padding:4px 9px;font-size:.8rem;font-weight:700}.accepted{background:#e8f8ee;color:#167443}.pending{background:#fff5d9;color:#8a5a00}.rejected{background:#ffe9e8;color:#b42318}.hint{color:var(--muted)}@media(max-width:950px){.grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.admin-wrap{padding:16px}.topbar{align-items:flex-start;flex-direction:column}.grid{grid-template-columns:1fr 1fr}.hero{padding:22px}.section{padding:15px}.metric strong{font-size:1.5rem}}
</style></head><body><main class="admin-wrap">
<header class="topbar"><div class="brand">CampusConnect <span class="hint">/ Admin</span></div><nav><a class="btn btn-soft" href="index.html">Portal</a><a class="btn btn-danger" href="logout.php">Log out</a></nav></header>
<section class="hero"><h1>Admin Dashboard</h1><p>Monitor recruitment activity, explore records and manage platform accounts.</p></section>
<section class="grid">
<div class="metric"><small>Students</small><strong><?=number_format($stats['students'])?></strong><div class="sub">Registered student accounts</div></div>
<div class="metric"><small>Companies</small><strong><?=number_format($stats['companies'])?></strong><div class="sub">Registered recruiters</div></div>
<div class="metric"><small>Vacancies</small><strong><?=number_format($stats['vacancies'])?></strong><div class="sub">Published job opportunities</div></div>
<div class="metric"><small>Applications</small><strong><?=number_format($stats['applications'])?></strong><div class="sub">Total applications submitted</div></div>
</section>
<section class="grid">
<div class="metric"><small>Placed students</small><strong><?=number_format($stats['placed_students'])?></strong><div class="sub">Students with accepted applications</div></div>
<div class="metric"><small>Accepted</small><strong><?=number_format($stats['accepted'])?></strong><div class="sub">Applications marked accepted</div></div>
<div class="metric"><small>Pending</small><strong><?=number_format($stats['pending'])?></strong><div class="sub">Awaiting company decision</div></div>
<div class="metric"><small>Rejected</small><strong><?=number_format($stats['rejected'])?></strong><div class="sub">Applications declined</div></div>
</section>
<section class="section"><div class="section-head"><h2>Reports</h2><span class="hint">Select a dataset to view</span></div><div class="report-grid">
<?php foreach($labels as $key=>$label):?><a class="report-link" href="admin_dash.php?report=<?=e($key)?>"><?=e($label)?> →</a><?php endforeach;?>
</div></section>
<section class="section"><div class="section-head"><h2>Admin actions</h2></div><div class="quicklinks"><a class="btn btn-soft" href="delete_student_a.php">Manage / delete student</a><a class="btn btn-soft" href="delete_company_a.php">Manage / delete company</a></div><p class="hint">Account removal permanently deletes related applications; company removal also deletes its vacancies.</p></section>
<?php if($report):?><section class="section"><div class="section-head"><h2><?=e($labels[$report])?></h2><a class="btn btn-soft" href="admin_dash.php">Clear report</a></div><div class="table-tools"><input id="reportSearch" type="search" placeholder="Search this report…" aria-label="Search report"><span class="hint" id="rowCount"><?=count($rows)?> records</span></div>
<?php if(!$rows):?><p class="hint">No records found for this report.</p><?php else:?><div class="table-wrap"><table id="reportTable"><thead><tr><?php foreach(array_keys($rows[0]) as $col):?><th><?=e($col==='12p'?'12th %':($col==='10p'?'10th %':ucwords(str_replace('_',' ',$col))))?></th><?php endforeach;?></tr></thead><tbody><?php foreach($rows as $row):?><tr><?php foreach($row as $col=>$val):?><td><?php if($col==='status'):$status=(int)$val;?><span class="status <?=$status===1?'accepted':($status===-1?'rejected':'pending')?>"><?=e($statusText($status))?></span><?php else:?><?=e($val)?><?php endif;?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><?php endif;?>
</main><script>
(()=>{const search=document.getElementById('reportSearch'),table=document.getElementById('reportTable'),counter=document.getElementById('rowCount');if(!search||!table)return;const rows=[...table.tBodies[0].rows];search.addEventListener('input',()=>{const q=search.value.trim().toLowerCase();let shown=0;rows.forEach(row=>{const match=row.textContent.toLowerCase().includes(q);row.hidden=!match;if(match)shown++;});counter.textContent=shown+' of '+rows.length+' records';});})();
</script></body></html>
