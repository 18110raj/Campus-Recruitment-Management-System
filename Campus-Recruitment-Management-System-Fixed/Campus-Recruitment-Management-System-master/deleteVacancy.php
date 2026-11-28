<?php
/** Delete a vacancy only if it belongs to the authenticated company. */
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (($_SESSION['type'] ?? '') !== 'Company' || empty($_SESSION['email'])) {
    header('Location: index.html'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string)($_SESSION['delete_vacancy_csrf'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(400); exit('Invalid request. Please return to your dashboard and try again.');
}
$jobId = filter_var($_POST['job_id'] ?? null, FILTER_VALIDATE_INT);
if (!$jobId || $jobId < 1) { http_response_code(400); exit('Invalid vacancy ID.'); }
require_once __DIR__ . '/config/database.php';
$companyStmt = $conn->prepare('SELECT name FROM companys WHERE email = ? LIMIT 1');
$companyStmt->bind_param('s', $_SESSION['email']);
$companyStmt->execute();
$company = $companyStmt->get_result()->fetch_assoc();
$companyStmt->close();
if (!$company) { header('Location: index.html'); exit; }
$deleteStmt = $conn->prepare('DELETE FROM vacancy WHERE job_id = ? AND company_name = ?');
$deleteStmt->bind_param('is', $jobId, $company['name']);
$deleteStmt->execute();
$deleteStmt->close();
header('Location: company_dash.php?vacancy_deleted=1');
exit;
