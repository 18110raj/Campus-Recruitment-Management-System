<?php
/**
 * Central MySQL/MariaDB connection.
 *
 * For InfinityFree, either set the CRMS_DB_* environment variables or
 * replace the four values below with the credentials shown in your
 * InfinityFree MySQL Database page.
 */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DB_HOST = getenv('CRMS_DB_HOST') ?: 'localhost';
$DB_USER = getenv('CRMS_DB_USER') ?: 'root';
$DB_PASS = getenv('CRMS_DB_PASS') ?: '';
$DB_NAME = getenv('CRMS_DB_NAME') ?: 'project';

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    error_log('CRMS database connection error: ' . $exception->getMessage());
    http_response_code(500);
    exit('Database connection failed. Check config/database.php and ensure the MySQL database exists.');
}
