# SalesPulse — Customer & Sales Management System (CSMS)

A production-ready, database-driven **Customer & Sales Management Dashboard** built for small businesses using **PHP 8+, MySQL/MariaDB, HTML5, CSS3, Vanilla JavaScript, and Chart.js**.

---

## 1. Project Overview

SalesPulse is a lightweight yet enterprise-grade business management system designed to track customer lifecycles, book sales transactions, manage partial and pending receivables, and visualize financial growth metrics in real time.

Built following a clean, modular multi-tier architecture:
```
Browser / UI  ──►  Page / API Controller  ──►  Service Layer  ──►  Repository Layer (PDO)  ──►  MySQL Database
```

### Key Highlights
- **100% Native PHP**: Zero external framework bloat (no Laravel or Node.js runtime required).
- **Secure Authentication & Session Management**: Timing-safe password hashing (`password_hash`), automatic session regeneration, brute-force rate-limiting, and idle session expiration.
- **Transactional Atomicity**: Full database transactions (`BEGIN`, `COMMIT`, `ROLLBACK`) for multi-step operations like inline customer creation alongside new invoices.
- **Receivables & Partial Payments**: Explicit payment tracking with dedicated payment records and real-time outstanding balance calculations.
- **Dynamic Analytics & Visualizations**: Interactive Chart.js trend lines, settlement status donuts, collection method breakdowns, and streaming CSV export.
- **Robust Security**: Cryptographic CSRF tokens on state-changing requests, PDO prepared statements, output escaping (`htmlspecialchars`), and CSV formula injection mitigation.

---

## 2. Technologies Used

- **Backend**: PHP 8.0+ / 8.2+ with PDO database connectivity.
- **Database**: MySQL 8.0+ or MariaDB 10.4+ (`utf8mb4_unicode_ci`).
- **Frontend Core**: HTML5 semantic markup, CSS3 (CSS Grid, Flexbox, CSS Custom Properties).
- **Client Scripting**: Vanilla JavaScript (ES6+), Fetch API with CSRF headers.
- **Data Visualization**: Chart.js v4.4 (loaded via official CDN).
- **Typography**: Inter (Google Fonts).

---

## 3. Project Directory Structure

```text
customer-sales-management/
│
├── index.php                      # Root entry router (directs to setup, dashboard, or login)
├── login.php                      # Authentication screen with rate-limiting & CSRF
├── logout.php                     # Secure session termination & cookie purge
├── setup.php                      # Interactive Web Installation Wizard & Admin Provisioner
├── composer.json                  # Standard PSR-4 autoloading definition & test scripts
├── .htaccess                      # Apache security headers, directory hiding & file protections
├── .gitignore                     # Git ignore rules for logs, credentials, and locks
├── README.md                      # Complete system documentation
│
├── config/                        # Configuration directory
│   ├── app.php                    # Application environment, base URL, timezone, debug flags
│   ├── database.php               # PDO database credentials & options
│   ├── database.example.php       # Sanitized database template for deployment
│   └── constants.php              # Global system constants, roles, and status enums
│
├── database/                      # Database scripts & schema definitions
│   ├── schema.sql                 # DDL creating users, customers, transactions, payments, etc.
│   ├── seed.sql                   # Realistic development seed dataset with dynamic dates
│   └── README.md                  # Database architecture guide
│
├── includes/                      # Reusable components & bootstrap
│   ├── bootstrap.php              # Autoloader, error handler, secure session, and timezone init
│   ├── auth.php                   # Authentication and role helper functions
│   ├── csrf.php                   # CSRF generation and verification helpers
│   ├── validation.php             # Input validation, sanitization, and constraints validator
│   ├── functions.php              # Global helper functions (escaping, formatting, badges, alerts)
│   ├── header.php                 # HTML <head>, navigation assets, and typography
│   ├── sidebar.php                # Responsive sidebar with active page highlights
│   ├── topbar.php                 # Page heading, search bar, and user profile dropdown
│   ├── footer.php                 # Page scripts, live clock, and copyright
│   └── flash-messages.php         # Session flash alert notifications renderer
│
├── pages/                         # User-facing application views
│   ├── dashboard.php              # KPI cards, Chart.js trends, recent records, top customers
│   ├── add-record.php             # Transaction form with inline customer creation & live calc
│   ├── records.php                # Filterable transaction grid, search, details modal, archive
│   ├── edit-record.php            # Transaction modification form
│   ├── customers.php              # Client directory, lifetime totals, add/edit modals
│   ├── customer-details.php       # Client profile, lifetime spend, ledger history table
│   ├── reports.php                # Date-period analytics, grouped bar charts, CSV export
│   ├── settings.php               # System parameters & server health diagnostics
│   ├── profile.php                # Admin profile editor & password change
│   └── 404.php                    # Custom 404 error page
│
├── actions/                       # State-changing POST action controllers
│   ├── save-record.php            # Processes new transaction submission (PRG pattern)
│   ├── update-record.php          # Processes transaction edits
│   ├── delete-record.php          # Archives / soft-deletes transactions
│   ├── save-customer.php          # Stores new customer record
│   ├── update-customer.php        # Updates customer record
│   ├── delete-customer.php        # Deactivates customer account safely
│   └── export-records.php         # Streams filtered records as sanitized CSV
│
├── api/                           # JSON REST API Endpoints
│   ├── dashboard.php              # API returning period KPIs and chart series
│   ├── customers.php              # API for customer search autocomplete & detail
│   ├── records.php                # API for transaction details & payment history
│   └── reports.php                # API for report aggregations
│
├── src/                           # Core Object-Oriented Architecture (App\ namespace)
│   ├── Database.php               # Singleton PDO connection & transaction manager
│   ├── Repositories/              # Data Access Layer (SQL Prepared Statements)
│   │   ├── UserRepository.php     # User credentials, attempts, and lockout
│   │   ├── CustomerRepository.php # Customer queries, metrics, and search
│   │   ├── TransactionRepository.php # Transaction queries, filtering, and sequence
│   │   └── PaymentRepository.php  # Payment records and ledger queries
│   ├── Services/                  # Business Logic Layer
│   │   ├── CustomerService.php    # Customer validation, uniqueness, and profile assembly
│   │   ├── TransactionService.php # Financial formulas, atomic customer creations, validation
│   │   ├── DashboardService.php   # Period date resolver, KPI cards, and chart formatting
│   │   └── ReportService.php      # Report datasets, breakdowns, and CSV streaming
│   └── Middleware/                # Request Filters
│       ├── AuthMiddleware.php     # Session check, timeout validator, and role authorization
│       └── CsrfMiddleware.php     # Cryptographic token generator and validator
│
├── assets/                        # Public static assets
│   ├── css/
│   │   ├── style.css              # Core design tokens, typography, buttons, and layouts
│   │   ├── dashboard.css          # KPI cards, chart boxes, top customer avatars
│   │   ├── forms.css              # Form groups, inputs, switches, calculation preview
│   │   ├── tables.css             # Data tables, sorting indicators, pagination, empty states
│   │   └── responsive.css         # Mobile drawer, media queries, and modal dialogs
│   ├── js/
│   │   ├── app.js                 # Global navigation drawer, modal controllers, clock
│   │   ├── dashboard.js           # Chart.js initialization for sales & profit and donut
│   │   ├── records.js             # Details modal loader & archive confirmations
│   │   ├── customers.js           # Add/edit customer modals and status toggles
│   │   └── reports.js             # Reports grouped bar chart and custom range toggles
│   └── images/                    # Asset images & branding
│
├── storage/                       # Application storage
│   └── logs/                      # Error and security audit logs (`error.log`)
│
├── bin/                           # Command-line administrative tools
│   └── setup.php                  # CLI database migration & administrator provisioner
│
└── tests/                         # Automated test suites
    ├── validation-tests.php       # Unit tests for input validation & CSRF
    └── calculation-tests.php      # Unit tests for financial margins, balances, & CSV safety
```

---

## 4. Prerequisites & Required PHP Extensions

Ensure your server meets the following requirements:
- **PHP**: 8.0, 8.1, 8.2, or 8.3.
- **MySQL / MariaDB**: MySQL 8.0+ or MariaDB 10.4+.
- **Mandatory PHP Extensions**:
  - `pdo` & `pdo_mysql` (Database connectivity)
  - `mbstring` (Multibyte string handling)
  - `openssl` (Secure token generation)
  - `session` (User state management)
  - `json` (API communication)

---

## 5. Quick Installation & Setup

### Option A: Automated CLI Setup (Fastest for Local Dev)
Open your terminal in the project root directory and run:

```bash
# 1. Initialize schema and seed realistic demo data
php bin/setup.php --seed

# 2. Or initialize an empty database for real production use
php bin/setup.php --name="Your Name" --email="admin@yourdomain.com" --pass="YourSecurePassword"
```

### Option B: Interactive Web Wizard
1. Start your local PHP server or navigate to the web directory in your browser:
   ```bash
   php -S 127.0.0.1:8000
   ```
2. Open `http://127.0.0.1:8000/setup.php`.
3. The wizard will automatically check your PHP extensions, create the database tables, and configure your primary administrator.

### Option C: Manual MySQL Import
```bash
# 1. Create database and schema
mysql -u root -p < database/schema.sql

# 2. (Optional) Seed realistic demo customers and transactions
mysql -u root -p customer_sales_db < database/seed.sql

# 3. Copy config/database.example.php to config/database.php and enter your credentials
```

---

## 6. Default Demo Credentials

When seeded via `seed.sql` or `php bin/setup.php --seed`:

| Role | Email | Password | Permissions |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@example.com` | `Admin@123456` | Full system access, settings, user profile, reports |
| **Staff Member** | `staff@example.com` | `Staff@123456` | Create & view customers and transaction records |

> **Security Warning**: Change demo passwords immediately via the in-app **My Profile** settings before deploying to any public server.

---

## 7. Running the Application Locally

You can run the application directly using PHP's built-in web server:

```bash
cd "c:\Users\vikra\Music\vishal website"
php -S 127.0.0.1:8000
```

Now open `http://127.0.0.1:8000` in any web browser.

---

## 8. Running Automated Test Suites

The application includes standalone CLI test suites:

```bash
# Run validation & CSRF security tests
php tests/validation-tests.php

# Run financial profit, partial balance, and CSV injection tests
php tests/calculation-tests.php
```

All 36 assertions will execute and report test passes with zero external dependencies.

---

## 9. Production Deployment Guide

### Shared Hosting (cPanel / DirectAdmin / Plesk)
1. **Upload Files**: Upload the project directory to your hosting account.
2. **Document Root**:
   - If deploying to the root domain, place files in `public_html/`.
   - Ensure the included `.htaccess` file is uploaded. It automatically restricts browser access to `config/`, `src/`, `database/`, and `storage/`.
3. **Database Configuration**:
   - Create a MySQL database and user via cPanel MySQL Database Wizard.
   - Import `database/schema.sql` via phpMyAdmin.
   - Update `config/database.php` with your database credentials.
4. **Permissions**:
   - Ensure `storage/logs/` has write permissions (`0755` or `0775`).

### VPS / Dedicated Server (Ubuntu / Debian / Nginx / Apache)

#### Apache VirtualHost Example
```apache
<VirtualHost *:80>
    ServerName sales.yourdomain.com
    DocumentRoot /var/www/customer-sales-management

    <Directory /var/www/customer-sales-management>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/csms_error.log
    CustomLog ${APACHE_LOG_DIR}/csms_access.log combined
</VirtualHost>
```

#### Nginx Configuration Example
```nginx
server {
    listen 80;
    server_name sales.yourdomain.com;
    root /var/www/customer-sales-management;
    index index.php index.html;

    # Protect private backend folders
    location ~ ^/(config|src|database|storage|tests|bin)/ {
        deny all;
        return 404;
    }

    # Deny access to sensitive files
    location ~ \.(sql|env|ini|log|lock|bak|md)$ {
        deny all;
        return 404;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

## 10. Database Backup & Restore

### Backup (mysqldump)
```bash
mysqldump -u [db_user] -p customer_sales_db > backup_$(date +%Y%m%d_%H%M%S).sql
```

### Restore
```bash
mysql -u [db_user] -p customer_sales_db < backup_file.sql
```

---

## 11. Security Features & Best Practices

1. **SQL Injection Prevention**: All database interactions in `src/Repositories/` utilize PDO prepared statements with strict parameter binding. Emulated prepares are disabled.
2. **XSS Mitigation**: All outputs rendered to the browser pass through the `e()` helper (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
3. **CSRF Tokens**: All forms and asynchronous state-changing operations require a cryptographically random, timing-safe verified token (`hash_equals`).
4. **Session Hardening**: Sessions are configured with `HttpOnly`, `SameSite=Lax`, and `Secure` (when HTTPS is enabled). Sessions regenerate their IDs after login to eliminate session fixation.
5. **Brute Force Throttling**: Failed login attempts are logged in the `login_attempts` table. Exceeding 5 failed attempts locks the IP/email combination for 15 minutes.
6. **CSV Formula Injection Safeguard**: Formulas starting with `=`, `+`, `-`, or `@` are escaped with an apostrophe prefix during CSV generation to protect spreadsheet users.
7. **Safe Error Handling**: Detailed database errors are routed to `storage/logs/error.log`, while users receive clean, sanitized feedback.

---

## 12. Troubleshooting Common Issues

| Issue | Cause | Resolution |
| :--- | :--- | :--- |
| **"Could not connect to database"** | MySQL server is down or credentials mismatch | Verify MySQL is running on port 3306 and check credentials in `config/database.php`. |
| **"Too many failed login attempts"** | Brute force lock triggered | Wait 15 minutes or execute `DELETE FROM login_attempts WHERE email='your@email.com';` in MySQL. |
| **"Invalid or expired CSRF token"** | Session expired or form sat idle | Refresh the page and re-submit the form. |
| **"Blank page / 500 error"** | PHP error with display disabled | Check `storage/logs/error.log` for the exact line and error description. |
| **Charts not rendering** | CDN blocked or offline | Verify internet connection or host Chart.js locally in `assets/js/`. |

---

## 13. License & Authorship

Developed for small business sales and customer lifecycle management.
Licensed under the **MIT License**. Free for commercial and private use.
