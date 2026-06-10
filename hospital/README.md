# 🏥 MediCare Hospital Appointment System

A complete PHP + MySQL hospital appointment booking system with patient portal and admin dashboard.

## Features

### Patient Portal
- ✅ Register & login (secure bcrypt passwords)
- ✅ Browse doctors by department
- ✅ Book appointments with interactive slot picker
- ✅ View all appointments with status
- ✅ Cancel upcoming appointments

### Admin Panel
- ✅ Dashboard with stats & today's schedule
- ✅ Manage all appointments (confirm / complete / cancel)
- ✅ Add, edit, enable/disable doctors
- ✅ View & manage patients
- ✅ Manage departments

## Tech Stack
- **Backend:** PHP 8.0+ (PDO, password_hash)
- **Database:** MySQL 5.7+ / MariaDB 10+
- **Frontend:** Vanilla HTML/CSS/JS (no frameworks)
- **Security:** CSRF tokens, prepared statements, session auth

---

## 🚀 Setup Instructions

### 1. Requirements
- PHP 8.0 or higher
- MySQL 5.7+ or MariaDB 10+
- Web server: Apache or Nginx with PHP support (XAMPP / LAMP / WAMP)

### 2. Place files
Copy the `hospital/` folder to your web root:
```
/var/www/html/hospital/         (Linux Apache)
C:/xampp/htdocs/hospital/       (XAMPP on Windows)
```

### 3. Create database
Open phpMyAdmin or MySQL CLI and run:
```sql
SOURCE /path/to/hospital/database.sql;
```
Or copy-paste the contents of `database.sql` into your SQL editor.

### 4. Configure database connection
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // your MySQL user
define('DB_PASS', '');            // your MySQL password
define('DB_NAME', 'hospital_db');
define('APP_URL', 'http://localhost/hospital');
```

### 5. Open in browser
```
http://localhost/hospital/
```

---

## 🔑 Default Credentials

### Admin
- URL: `http://localhost/hospital/admin/login.php`
- Email: `admin@hospital.com`
- Password: `Admin@123`

### Test Patient
- URL: `http://localhost/hospital/patient/login.php`
- Email: `raj.kumar@example.com`
- Password: `Patient@123`

---

## 📂 Project Structure

```
hospital/
├── index.php                    # Homepage (doctors & departments)
├── database.sql                 # Full DB schema + seed data
├── includes/
│   ├── config.php               # DB config & connection
│   └── auth.php                 # Auth, CSRF, flash messages
├── assets/
│   └── css/style.css            # All styles
├── patient/
│   ├── register.php             # Patient registration
│   ├── login.php                # Patient login
│   ├── logout.php               # Patient logout
│   ├── dashboard.php            # View & cancel appointments
│   ├── book.php                 # Step-by-step booking wizard
│   └── get_doctors.php          # AJAX: doctors by department
└── admin/
    ├── login.php                # Admin login
    ├── logout.php               # Admin logout
    ├── dashboard.php            # Stats & today's schedule
    ├── appointments.php         # Manage all appointments
    ├── doctors.php              # Add/edit/disable doctors
    ├── patients.php             # View & manage patients
    ├── departments.php          # Manage departments
    └── includes/sidebar.php     # Shared nav layout
```

---

## 🔒 Security Features
- Passwords hashed with bcrypt (cost 12)
- CSRF token on all forms
- PDO prepared statements (SQL injection safe)
- Session-based authentication
- Input sanitization with `htmlspecialchars`

## 🛠 Customization
- Update hospital name in `includes/config.php` → `APP_NAME`
- Add more departments via the Admin → Departments panel
- Doctor availability days are comma-separated: `Mon,Tue,Wed,Thu,Fri`
