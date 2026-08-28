# PharmaCare RMS - Role-Based Pharmacy Management System

> **PHASE 1: Foundation & Authentication System (RBAC)**

A lightweight, secure, and modern Pharmacy Management System built with **Raw PHP (PDO)**, **MySQL**, **Bootstrap 5**, and **Vanilla JavaScript**.

---

## 📁 Phase 1 Folder Structure

```text
pharmacy-mgt/
├── admin/
│   └── dashboard.php           # Admin dashboard shell (Role-guarded)
├── assets/
│   ├── css/
│   │   └── style.css           # SaaS professional theme (Navy/Teal/Slate)
│   ├── images/
│   │   ├── default_avatar.svg  # Default user avatar placeholder
│   │   └── logo.svg            # PharmaCare SVG Brand Logo
│   └── js/
│       └── script.js           # Sidebar toggle & interactive controls
├── auth/
│   ├── login.php               # Bootstrap 5 Sign In form with flash alerts
│   ├── logout.php              # Session destruction & redirect
│   └── process_login.php       # PDO prepared auth with bcrypt verification
├── cashier/
│   └── dashboard.php           # Cashier dashboard shell (Role-guarded)
├── config/
│   ├── constants.php           # Global settings, BASE_URL auto-detection
│   └── db.php                  # Reusable PDO database connection handler
├── database/
│   └── 01_users_table.sql      # Database schema + default admin seed
├── includes/
│   ├── auth_check.php          # Session & role-based route guard
│   ├── footer.php              # Global footer component
│   ├── functions.php           # Sanitization, flash messages, RBAC helpers
│   ├── header.php              # Global topbar & HTML head component
│   └── sidebar.php             # Role-aware collapsible sidebar
├── index.php                   # Smart router (redirects to login or dashboard)
└── README.md                   # Setup and usage documentation
```

---

## 🚀 Setup & Installation Instructions

### 1. Requirements
- **PHP 8.0+** with `pdo_mysql` and `session` extensions enabled
- **MySQL 5.7+** or **MariaDB 10.4+** (e.g. via XAMPP / WampServer)
- Modern Web Browser (Chrome, Firefox, Edge, Safari)

### 2. Database Import
1. Start **Apache** and **MySQL** in your XAMPP Control Panel.
2. Open phpMyAdmin (`http://localhost/phpmyadmin/`) or MySQL CLI.
3. Import `database/01_users_table.sql`.
   - The script creates the `pharmacy_db` database, sets up the `users` table, and inserts the default administrator.

Alternatively via MySQL Command Line:
```bash
mysql -u root -p < database/01_users_table.sql
```

### 3. Configuration
Database settings are defined in [`config/constants.php`](file:///c:/xampp/htdocs/pharmacy-mgt/config/constants.php).
Default settings for standard local development:
- **Host**: `localhost`
- **Port**: `3306`
- **Database**: `pharmacy_db`
- **User**: `root`
- **Password**: `""` (blank)

If your MySQL configuration uses a custom password or port, update `config/constants.php` accordingly.

### 4. Running the Application
Access the project via your local server:
```text
http://localhost/pharmacy-mgt/
```

Or using PHP built-in web server:
```bash
php -S localhost:8000
```
Then visit `http://localhost:8000`.

---

## 🔑 Default Administrator Credentials

| Role | Username | Email | Password |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin@pharmacy.com` | `Admin@123` |

---

## 🛡️ Security & Features Implemented in Phase 1

- **PDO Prepared Statements**: SQL injection prevention on all database queries.
- **Bcrypt Password Hashing**: Passwords are never stored or compared in plaintext (`password_hash` & `password_verify`).
- **Session Protection & Fixation Defense**: `session_regenerate_id(true)` invoked on successful authentication.
- **Role-Based Access Control (RBAC)**: `auth_check.php` verifies role authorization per page and redirects unauthorized requests with flash alerts.
- **Collapsible Sidebar Layout**: Responsive sidebar with desktop collapse (icon mode) and mobile off-canvas drawer.
- **Clean SaaS UI**: Professional Navy, Slate, and Teal styling without neon gradients.