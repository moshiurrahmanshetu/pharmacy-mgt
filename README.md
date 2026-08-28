# PharmaCare RMS - Role-Based Pharmacy Management System

> **PHASE 1, PHASE 2 & PHASE 3: Auth (RBAC), Inventory & Procurement/Purchases**

A lightweight, secure, and modern Pharmacy Management System built with **Raw PHP (PDO)**, **MySQL**, **Bootstrap 5**, and **Vanilla JavaScript**.

---

## 📁 Project Folder Structure

```text
pharmacy-mgt/
├── admin/
│   ├── dashboard.php               # Admin dashboard shell (Role-guarded)
│   ├── medicine/
│   │   ├── add_batch.php           # Add new batch to existing medicine
│   │   ├── add_medicine.php        # Register new medicine with full specifications
│   │   ├── batches.php             # Global batch tracker & expiry alert dashboard
│   │   ├── categories.php          # Category CRUD (AJAX modals + FK protection)
│   │   ├── edit_medicine.php       # Update medicine details
│   │   ├── medicines.php           # Medicine catalog with search, filter & low-stock alerts
│   │   └── view_medicine.php       # Medicine overview + active batches & expiry breakdown
│   ├── purchase/
│   │   ├── add_purchase.php        # Multi-item dynamic purchase entry screen
│   │   ├── process_purchase.php    # Atomic transaction handler & batch stock increment
│   │   ├── purchases.php           # Purchase invoices list with filtering & KPI metrics
│   │   └── view_purchase.php       # Printable purchase invoice detail view
│   └── supplier/
│       └── suppliers.php           # Supplier CRUD (AJAX modals + purchase FK protection)
├── assets/
│   ├── css/
│   │   └── style.css               # SaaS professional theme (Navy/Teal/Slate)
│   ├── images/
│   │   ├── default_avatar.svg      # Default user avatar placeholder
│   │   └── logo.svg                # PharmaCare SVG Brand Logo
│   └── js/
│       └── script.js               # Sidebar toggle & interactive controls
├── auth/
│   ├── login.php                   # Bootstrap 5 Sign In form with flash alerts
│   ├── logout.php                  # Session destruction & redirect
│   └── process_login.php           # PDO prepared auth with bcrypt verification
├── cashier/
│   └── dashboard.php               # Cashier dashboard shell (Role-guarded)
├── config/
│   ├── constants.php               # Global settings, dynamic BASE_URL
│   └── db.php                      # Reusable PDO database connection handler
├── database/
│   ├── 01_users_table.sql          # Phase 1: Database schema + default admin seed
│   ├── 02_inventory_tables.sql      # Phase 2: Categories, Medicines, Batches + sample data
│   └── 03_purchase_tables.sql       # Phase 3: Suppliers, Purchases, Purchase Items
├── includes/
│   ├── auth_check.php              # Session & role-based route guard
│   ├── footer.php                  # Global footer component
│   ├── functions.php               # Sanitization, flash messages, stock calculator, RBAC
│   ├── header.php                  # Global topbar & HTML head component
│   └── sidebar.php                 # Role-aware collapsible sidebar
├── pharmacist/
│   ├── dashboard.php               # Pharmacist dashboard shell (Role-guarded)
│   ├── medicine/
│   │   ├── medicines.php           # Read-only medicine catalog & stock tracking
│   │   └── view_medicine.php       # Read-only medicine & batch breakdown
│   └── purchase/
│       ├── purchases.php           # Read-only purchase invoices catalog
│       └── view_purchase.php       # Read-only purchase invoice detail view
├── index.php                       # Smart router (redirects to login or dashboard)
└── README.md                       # Setup and usage documentation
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
3. Import the SQL scripts in numerical order:
   - `database/01_users_table.sql`
   - `database/02_inventory_tables.sql`
   - `database/03_purchase_tables.sql`

Alternatively via MySQL Command Line:
```bash
mysql -u root -p < database/01_users_table.sql
mysql -u root -p < database/02_inventory_tables.sql
mysql -u root -p < database/03_purchase_tables.sql
```

### 3. Configuration
Database settings are defined in [`config/constants.php`](file:///c:/xampp/htdocs/pharmacy-mgt/config/constants.php).
Default settings for standard local development:
- **Host**: `localhost`
- **Port**: `3306`
- **Database**: `pharmacy_db`
- **User**: `root`
- **Password**: `""` (blank)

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

## 🛡️ Key Features Implemented Across Phases 1, 2 & 3

- **Atomic Purchase Transactions**: Every purchase order writes to `purchases` and `purchase_items` and seamlessly increases `medicine_batches` quantity (or creates a new batch) inside a single PDO database transaction.
- **Dynamic Stock Calculation**: Inventory stock is calculated dynamically via `SUM(quantity)` from active batches (`getMedicineStock()`) — zero duplicate or desynchronized stock data.
- **Supplier Relationship Management**: Complete vendor database with purchase history protection (suppliers with active invoice history cannot be deleted).
- **Proactive Expiry Tracking**: Categorizes batches in real-time as **Valid**, **Near Expiry (≤90 days)**, or **Expired**.
- **Role-Based Access Control (RBAC)**: Distinct permissions for **Administrator** (Full Management), **Pharmacist** (Read-Only Inventory & Purchases), and **Cashier** (Restricted).