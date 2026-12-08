# Secure Employee Management Web Application (LAMP Stack)

A role-based Employee Management web application built on **Kali Linux** using **Apache, MariaDB (SQL), and PHP** with security hardening, audit logging, and cloud deployment.

- **Live Demo:** https://rahul-emp-system.infinityfreeapp.com
- **Demo Admin Login:** `demo_admin` / `Demo@1234` *(Invite Code: `ADMIN2026`)*

## Security & Access Control Features
- **Role-Based Access Control (RBAC):** Separates Standard Users (View/Search only) from Administrators (Full CRUD + Audit Logs).
- **Locked-Down Admin Registration:** New accounts default to Standard User; Administrator registration requires a secret invite code (`ADMIN2026`).
- **Authentication Hardening:** Uses `password_hash()` (bcrypt), 3-attempt brute-force login lockout (5-minute lock), and 10-minute session inactivity auto-logout.
- **Injection & XSS Prevention:** Uses MySQLi Prepared Statements for all database queries and `htmlspecialchars()` for output sanitization.
- **Audit Logging & CSV Export:** Records logins, failed login attempts, lockouts, and CRUD actions with timestamps; allows admins to export records to CSV.
- **Server & Transport Security:** Configured `.htaccess` directory protection (`Options -Indexes`) and HTTPS/SSL encryption.

## Local Setup Instructions
1. Install Apache, PHP, and MariaDB:
   `sudo apt update && sudo apt install -y apache2 php libapache2-mod-php php-mysql mariadb-server`
2. Import `database.sql` into MariaDB and create database user `emp_user`.
3. Copy the PHP and CSS files to `/var/www/html/employee_app/` and update `db.php` with your database credentials.
4. Set file ownership to `www-data` (`sudo chown -R www-data:www-data /var/www/html/employee_app`).
