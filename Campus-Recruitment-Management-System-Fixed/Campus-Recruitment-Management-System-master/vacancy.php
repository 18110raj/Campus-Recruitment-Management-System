<?php
/** Modernized vacancy creation: company-only access, validation, CSRF and prepared SQL. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
require_once __DIR__ . '/config/database.php';

if (($_SESSION['type'] ?? '') !== 'Company' || empty($_SESSION['email'])) {
    header('Location: index.html');
    exit;
}
if (empty($_SESSION['vacancy_csrf'])) {
    $_SESSION['vacancy_csrf'] = bin2hex(random_bytes(32));
}
$errors = [];
$success = '';
$values = [
    'job_title' => '', 'salary' => '', 'location' => '', 'deadline' => '', 'bond' => '',
    '10p' => '', '12p' => '', 'year' => '', 'cpi' => '', 'degree' => '', 'age' => '', 'branch' => ''
];
$degrees = ['B.Tech', 'M.Tech', 'B.E', 'M.E', 'BCA', 'MCA', 'MSC'];
$branches = ['CSE', 'IT', 'ECE', 'MEE', 'MSME', 'CHE'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) $values[$key] = trim((string)($_POST[$key] ?? ''));
    if (!hash_equals($_SESSION['vacancy_csrf'], (string)($_POST['csrf_token'] ?? ''))) $errors[] = 'Your form session expired. Refresh the page and try again.';
    if ($values['job_title'] === '' || mb_strlen($values['job_title']) > 120) $errors[] = 'Job title is required (maximum 120 characters).';
    if (!is_numeric($values['salary']) || (float)$values['salary'] <= 0 || (float)$values['salary'] > 1000000) $errors[] = 'Salary must be a valid positive amount in LPA.';
    if ($values['location'] === '' || mb_strlen($values['location']) > 120) $errors[] = 'Location is required (maximum 120 characters).';
    $date = DateTime::createFromFormat('Y-m-d', $values['deadline']);
    if (!$date || $date->format('Y-m-d') !== $values['deadline'] || $values['deadline'] < date('Y-m-d')) $errors[] = 'Choose a valid deadline that is today or later.';
    if ($values['bond'] === '' || filter_var($values['bond'], FILTER_VALIDATE_INT) === false || (int)$values['bond'] < 0 || (int)$values['bond'] > 20) $errors[] = 'Bond must be a whole number between 0 and 20 years.';
    foreach (['10p' => '10th percentage', '12p' => '12th percentage'] as $key => $label) if (!is_numeric($values[$key]) || (float)$values[$key] < 0 || (float)$values[$key] > 100) $errors[] = $label . ' must be between 0 and 100.';
    if (filter_var($values['year'], FILTER_VALIDATE_INT) === false || (int)$values['year'] < 2000 || (int)$values['year'] > 2100) $errors[] = 'Passing year must be between 2000 and 2100.';
    if (!is_numeric($values['cpi']) || (float)$values['cpi'] < 0 || (float)$values['cpi'] > 10) $errors[] = 'Minimum CPI must be between 0 and 10.';
    if (!in_array($values['degree'], $degrees, true)) $errors[] = 'Select a valid course/degree.';
    if (!in_array($values['branch'], $branches, true)) $errors[] = 'Select a valid branch.';
    if (filter_var($values['age'], FILTER_VALIDATE_INT) === false || (int)$values['age'] < 18 || (int)$values['age'] > 80) $errors[] = 'Maximum age must be between 18 and 80.';

    if (!$errors) {
        // Resolve the company identity from the authenticated email; never trust posted/session company name.
        $companyLookup = $conn->prepare('SELECT name FROM companys WHERE email = ? LIMIT 1');
        $companyLookup->bind_param('s', $_SESSION['email']);
        $companyLookup->execute();
        $company = $companyLookup->get_result()->fetch_assoc();
        $companyLookup->close();
        if (!$company) {
            $errors[] = 'Company account could not be verified. Please log in again.';
        } else {
            $companyName = $company['name'];
            $salary = (float)$values['salary']; $bond = (int)$values['bond']; $age = (int)$values['age'];
            $cpi = (float)$values['cpi']; $year = (int)$values['year']; $twp = (float)$values['12p']; $tenp = (float)$values['10p'];
            $stmt = $conn->prepare('INSERT INTO vacancy (company_name, job_title, salary, location, deadline, bond, age_e, degree_e, cpi_e, year_e, `12p_e`, `10p_e`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssdssiisdidd', $companyName, $values['job_title'], $salary, $values['location'], $values['deadline'], $bond, $age, $values['degree'], $cpi, $year, $twp, $tenp);
            try {
                $stmt->execute();
                $stmt->close();
                $_SESSION['vacancy_csrf'] = bin2hex(random_bytes(32));
                header('Location: company_dash.php?vacancy_created=1');
                exit;
            } catch (mysqli_sql_exception $e) {
                error_log('Vacancy insert failed: ' . $e->getMessage());
                $errors[] = 'The vacancy could not be saved. Check your database schema and try again.';
                $stmt->close();
            }
        }
    }
}
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create vacancy | Campus Recruitment</title>
<link rel="stylesheet" href="CSS/modern-dashboard.css">
<style>
:root{--ink:#15243a;--muted:#64748b;--line:#e2e8f0;--brand:#2457d6;--surface:#fff;--bg:#f4f7fb}
body{margin:0;background:var(--bg);font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink)}
.vac-nav{display:flex;justify-content:space-between;align-items:center;padding:16px clamp(16px,5vw,60px);background:#fff;border-bottom:1px solid var(--line)}.brand{font-weight:800;color:var(--ink);text-decoration:none}.vac-nav a:last-child{color:var(--brand);font-weight:600;text-decoration:none}
.wrap{max-width:980px;margin:34px auto;padding:0 16px}.intro{margin-bottom:22px}.intro h1{font-size:clamp(1.8rem,4vw,2.5rem);margin:0 0 8px}.intro p{color:var(--muted);margin:0}.form-card{background:var(--surface);border:1px solid var(--line);border-radius:20px;padding:clamp(18px,4vw,34px);box-shadow:0 15px 35px rgba(20,40,80,.06)}.section-title{font-size:1.15rem;margin:0 0 18px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.field{display:flex;flex-direction:column;gap:7px}.field.full{grid-column:1/-1}.field label{font-weight:650;font-size:.94rem}.field input,.field select{width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:10px;padding:12px;background:white;font:inherit;min-height:46px}.field input:focus,.field select:focus{outline:3px solid #dbeafe;border-color:var(--brand)}.hint{color:var(--muted);font-size:.82rem}.actions{display:flex;align-items:center;gap:12px;margin-top:26px;flex-wrap:wrap}.submit{border:0;border-radius:10px;background:var(--brand);color:#fff;padding:13px 20px;font-weight:700;cursor:pointer}.cancel{color:var(--muted);text-decoration:none;padding:10px}.alerts{border-radius:12px;padding:14px 18px;margin-bottom:18px}.alerts.error{background:#fff1f2;border:1px solid #fecdd3;color:#9f1239}.alerts ul{margin:6px 0 0;padding-left:20px}.required{color:#dc2626}.foot{padding:24px;text-align:center;color:var(--muted);font-size:.9rem}
@media(max-width:650px){.grid{grid-template-columns:1fr}.field.full{grid-column:auto}.vac-nav{gap:12px}.wrap{margin:24px auto}}
</style>
</head>
<body>
<nav class="vac-nav"><a class="brand" href="company_dash.php">Campus Recruitment</a><a href="company_dash.php">← Back to dashboard</a></nav>
<main class="wrap"><header class="intro"><h1>Create a job vacancy</h1><p>Share the role and eligibility requirements with students.</p></header>
<?php if ($errors): ?><div class="alerts error" role="alert"><strong>Please correct the following:</strong><ul><?php foreach($errors as $error): ?><li><?=e($error)?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="form-card" method="post" action="vacancy.php" novalidate>
<input type="hidden" name="csrf_token" value="<?=e($_SESSION['vacancy_csrf'])?>">
<h2 class="section-title">Job details</h2><div class="grid">
<div class="field"><label for="job_title">Job title <span class="required">*</span></label><input id="job_title" name="job_title" maxlength="120" required value="<?=e($values['job_title'])?>" placeholder="e.g. Software Engineer"></div>
<div class="field"><label for="salary">Annual package (LPA) <span class="required">*</span></label><input id="salary" name="salary" type="number" min="0.01" max="1000000" step="0.01" required value="<?=e($values['salary'])?>" placeholder="e.g. 6.5"></div>
<div class="field"><label for="location">Job location <span class="required">*</span></label><input id="location" name="location" maxlength="120" required value="<?=e($values['location'])?>" placeholder="City or Remote"></div>
<div class="field"><label for="deadline">Application deadline <span class="required">*</span></label><input id="deadline" name="deadline" type="date" min="<?=date('Y-m-d')?>" required value="<?=e($values['deadline'])?>"></div>
<div class="field"><label for="bond">Bond duration (years) <span class="required">*</span></label><input id="bond" name="bond" type="number" min="0" max="20" step="1" required value="<?=e($values['bond'])?>"></div>
<div class="field"><label for="age">Maximum age <span class="required">*</span></label><input id="age" name="age" type="number" min="18" max="80" required value="<?=e($values['age'])?>"></div>
<div class="field"><label for="degree">Eligible degree <span class="required">*</span></label><select id="degree" name="degree" required><option value="">Choose degree</option><?php foreach($degrees as $degree):?><option value="<?=e($degree)?>" <?=$values['degree']===$degree?'selected':''?>><?=e($degree)?></option><?php endforeach;?></select></div>
<div class="field"><label for="branch">Eligible branch <span class="required">*</span></label><select id="branch" name="branch" required><option value="">Choose branch</option><?php foreach($branches as $branch):?><option value="<?=e($branch)?>" <?=$values['branch']===$branch?'selected':''?>><?=e($branch)?></option><?php endforeach;?></select><span class="hint">Branch is displayed in the form; the original database schema does not appear to have a branch eligibility column, so it is not saved.</span></div>
<div class="field"><label for="year">Passing year <span class="required">*</span></label><input id="year" name="year" type="number" min="2000" max="2100" required value="<?=e($values['year'])?>" placeholder="2027"></div>
<div class="field"><label for="cpi">Minimum CPI / CGPA (0–10) <span class="required">*</span></label><input id="cpi" name="cpi" type="number" min="0" max="10" step="0.01" required value="<?=e($values['cpi'])?>"></div>
<div class="field"><label for="10p">Minimum 10th percentage <span class="required">*</span></label><input id="10p" name="10p" type="number" min="0" max="100" step="0.01" required value="<?=e($values['10p'])?>"></div>
<div class="field"><label for="12p">Minimum 12th percentage <span class="required">*</span></label><input id="12p" name="12p" type="number" min="0" max="100" step="0.01" required value="<?=e($values['12p'])?>"></div>
</div><div class="actions"><button class="submit" type="submit">Create vacancy</button><a class="cancel" href="company_dash.php">Cancel</a></div>
</form></main><footer class="foot">Campus Recruitment Management System · Vacancy creation</footer>
</body></html>
