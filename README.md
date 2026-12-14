# Employee Management System

A core PHP & MySQL Employee Management System styled with HTML, CSS, and Bootstrap 5.

## Features
- **Authentication (Registration & Login)**: Password hashing (`password_hash` / `password_verify`), duplicate email validation, CSRF protection.
- **Sessions & Cookies**: PHP sessions (`$_SESSION`) for authenticated user state, plus `ems_remember` (30-day persistent login verified against a hashed DB token), `ems_last_email`, and `ems_last_visit` cookies.
- **Employee CRUD**: Create, Read (with search, department/status filters, and pagination), Update, and Delete employee records using `mysqli` prepared statements.
- **Form Handling & Validation**: Server-side field validation (`includes/helpers.php`) with inline Bootstrap validation feedback.
- **Image Upload**: Optional employee profile photo upload (`JPG`, `PNG`, `WEBP`, `GIF`, max 2 MB) validated by real MIME type (`finfo`), with live preview and automatic file cleanup on replacement or deletion.

## Setup in XAMPP
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open `http://localhost/employee-management-system/` in your browser.
   - `config/db.php` automatically creates the `employee_management_db` database and required tables (`users`, `employees`) on first run.
   - Alternatively, you can import `database.sql` manually via phpMyAdmin.
3. Click **Register now** to create an account, then sign in and start managing employees.
