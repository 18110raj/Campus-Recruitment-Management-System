# Campus Recruitment Management System — Modernized UI

The original project dates from 2018 and uses PHP, MySQL, HTML, CSS, JavaScript and Bootstrap 3. This update refreshes the interface while keeping the original PHP endpoints, form names, and database-driven workflow in place.

## What changed
- **Landing page:** modern CampusConnect brand, responsive hero, portal role cards, sign-in panel, feature sections, responsive navigation, scroll reveal, and light/dark toggle.
- **Login:** modernized styling, account-role selector, accessible labels, email/password fields, show/hide password, and existing `login.php` form target retained.
- **Legacy pages:** shared responsive theme applied to student, company and admin dashboards; vacancy form; student/company registration pages; and static dashboard mockups.
- **Tables and forms:** cleaner tables, horizontal overflow support on small screens, consistent spacing, focus styles, improved input styling, cards, and buttons.
- **Enhancement JS:** safely adds responsive table wrappers and subtle reveal effects without replacing backend functions.

## Files added
- `CSS/modern.css` — landing page design system.
- `CSS/modern-dashboard.css` — visual upgrade layer for older PHP/HTML pages.
- `JS/modern.js` — landing page interactions.
- `JS/modern-dashboard.js` — small legacy page usability enhancements.

## Run locally (Windows + XAMPP)
1. Extract this ZIP.
2. Copy the `Campus-Recruitment-Management-System-master` folder to `C:\\xampp\\htdocs\\`.
3. Start **Apache** and **MySQL** in XAMPP.
4. Import the project's database SQL file (if included) into phpMyAdmin. The original project README contains its setup notes; verify database name and credentials in the PHP files.
5. Open `http://localhost/Campus-Recruitment-Management-System-master/`.

## Important
This is a **UI modernization, not a production-ready backend rewrite**. Legacy backend code still requires security and compatibility work, including prepared statements against SQL injection, password hashing (`password_hash` / `password_verify`), secure session handling, server-side validation, CSRF protection, and replacing hard-coded database credentials. Check the PHP version compatibility and database schema before running. Do not deploy publicly until these issues are addressed.

## Modernization step 2 — login and database configuration
- Added `config/database.php` as a central MySQL connection configuration, using environment variables and UTF-8 (`utf8mb4`).
- Replaced the legacy login handler with prepared statements to prevent SQL injection in email lookups.
- Added input validation, safer session cookie settings, and session ID regeneration after login.
- Supports existing plaintext passwords temporarily, then upgrades them to `password_hash()` hashes on successful login; hashed passwords use `password_verify()`.
- Admin credentials are now environment-configurable. Set `CRMS_ADMIN_EMAIL` and `CRMS_ADMIN_PASSWORD`; admin login is intentionally disabled if no admin password is configured.
- Local XAMPP defaults: DB host `localhost`, DB user `root`, blank password, database `project`. Change these in environment variables or config for your setup.
- Verification: PHP syntax checks are run where PHP CLI is available. Database/login behavior still needs to be tested against the project's imported database.

## Modernization step 3 — secure registration and refreshed forms
- Converted student/company registration pages to PHP so they can issue session-backed CSRF tokens; updated all landing-page links.
- Rebuilt both registration forms with responsive layouts, clear sections, accessible labels, correct input types, browser validation, password show/hide, and mobile-friendly styling.
- Student and company registration now validate values server-side, check duplicate email addresses, use prepared statements, hash passwords with `password_hash()`, and avoid exposing raw database errors to users.
- Preserved the legacy form field names and positional INSERT column order to maintain compatibility with the original database (the schema itself was not provided, so column-order assumptions still need confirmation against the imported SQL database).
- Added `CSS/registration.css` and `JS/registration.js`.
- Verification: PHP lint checks pass; HTML form wiring and matching POST names reviewed. Live database tests remain pending because no imported database is available in this environment.

## Modernization step 4 — vacancy creation and company job management
- Rebuilt `vacancy.php` as a responsive, modern job-posting form with server-side validation for title, salary, location, deadline, bond, age, degree, passing year, CPI/CGPA and school percentages.
- Requires a logged-in Company account; resolves the company name from the authenticated email rather than accepting a client-supplied company identity.
- Added session CSRF validation and uses the shared database config plus a prepared INSERT, with quoted legacy numeric-leading eligibility column names.
- Kept the original vacancy fields/database shape. Branch is currently offered in the form but **not saved** because no branch eligibility column was confirmed in the source schema; this limitation is shown beside the field.
- Company dashboard vacancy list now uses a prepared query, escaped display values, a client-side search by job title/location/ID, and clearer empty state.
- Vacancy deletion now requires company authentication, CSRF validation, a valid ID, and deletes only rows belonging to the authenticated company's name using a prepared statement.
- Company dashboard access is restricted to authenticated Company accounts and its company profile/application lookups were moved to prepared statements/shared database configuration.
- Verification: PHP 8.4 CLI syntax checks pass for the changed files. Live posting/deletion and schema compatibility remain unverified because the project database is not available in this workspace.


## Step 5 — Student dashboard and applications (2026-11-27)
- Rebuilt `student_dash.php` as a responsive student portal with profile summary, opportunity statistics, vacancy cards, search, eligibility filtering, checklist and application status.
- Replaced `apply.php` with POST-only application submission, student authentication, CSRF validation, server-side eligibility/deadline checks, duplicate prevention, prepared statements and company email resolution.
- Branch eligibility remains explicitly unavailable because the legacy vacancy schema does not persist the branch requirement.
- Database-backed integration testing requires the legacy MySQL schema and a running database; PHP syntax checks are recorded separately.
- Hardened legacy `check.php` and `getvacancies.php` AJAX endpoints with student-session authorization, prepared queries, and escaped output.


## Step 6 — Company dashboard and applicant management (2026-11-27)
- Replaced the applicant table with joined prepared queries showing applicant name/email, vacancy title, application ID and current status.
- Added applicant search by name, email, job title and application ID, a profile-view action, and inline status management (Pending / Accepted / Rejected).
- `updateStatus.php` now requires Company authentication, POST, CSRF token, valid status, and updates only an application owned by the authenticated company email using a prepared statement.
- `getstudent.php` now authenticates recruiters and limits profile access to students who applied to the requesting company; profile values are escaped.
- `getjobdetails.php` now authenticates recruiters and limits vacancy details to jobs owned by the requesting company; values are escaped.
- Fixed the malformed dashboard stylesheet link and added a status-update success notice.
- Verification: PHP syntax checks pass for changed files; ZIP integrity checked. Live MySQL/recruiter workflow testing remains pending because no database is available in this environment.

## Step 7 — Admin dashboard and management (2026-11-27)
- Rebuilt `admin_dash.php` with strict Admin-session gating, shared database configuration, summary metrics (students, companies, vacancies, applications, accepted/pending/rejected and distinct placed students), and searchable reports for student/company/vacancy/application/placed records.
- Added responsive dashboard layout, cards, report selectors and client-side report search; table output is escaped.
- Rebuilt admin student/company management screens with search and confirmation prompts.
- Added `admin_delete.php`: Admin-only POST endpoint, CSRF validation, prepared statements and transaction-based cleanup. Student removal cleans that student's applications; company removal cleans company applications, applications for its vacancies, vacancies and company account.
- Added `logout.php` to clear the session and expire its cookie. Updated dashboard logout links.
- Verification: PHP syntax checks and archive integrity check performed. Live database/report/delete integration testing remains pending because the database is not available in this workspace. Admin reports depend on the legacy schema columns used by the original project.

## Admin credentials configured (Step 7.1)
- Admin email configured: `egod559@gmail.com`.
- Admin password is stored as a `password_hash()` hash in `config/admin.php`; the plaintext password is not stored in project files.
- Admin login uses `password_verify()` against the hash.
- Recommended: change the temporary password to a unique, stronger password before deploying or sharing this ZIP.
