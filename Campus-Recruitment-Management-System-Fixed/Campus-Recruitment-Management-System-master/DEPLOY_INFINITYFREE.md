# InfinityFree deployment

1. Upload the contents of this project folder into `htdocs/Campus-Recruitment-Management-System-master/` (or your chosen web root).
2. In InfinityFree, create a MySQL database from **MySQL Databases**.
3. Open the database's **phpMyAdmin**.
4. Select the database and use **Import** to import `project.sql` from this project.
5. Open `config/database.php` and replace the fallback values if your InfinityFree account does not provide environment variables:
   - `$DB_HOST` = MySQL hostname shown by InfinityFree
   - `$DB_USER` = MySQL username
   - `$DB_PASS` = MySQL password
   - `$DB_NAME` = MySQL database name
6. Visit `index.html` and register a student or company account.

The SQL file is a database import file. It does **not** need to be uploaded into `htdocs` for PHP to execute it.

## Local XAMPP

The default values in `config/database.php` are:

- host: `localhost`
- user: `root`
- password: empty
- database: `project`

Create a database named `project` in phpMyAdmin and import `project.sql`.
