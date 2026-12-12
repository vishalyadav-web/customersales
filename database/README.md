# Customer & Sales Management System — Database Guide

This directory contains the database definition and seed data for the Customer & Sales Management System (CSMS).

## Database Requirements
- **MySQL 8.0+** or **MariaDB 10.4+**
- **Default Database Name:** `customer_sales_db`
- **Character Set:** `utf8mb4`
- **Collation:** `utf8mb4_unicode_ci`

---

## Files in this Directory

| File | Description |
| :--- | :--- |
| `schema.sql` | Complete DDL statements creating all tables, indexes, constraints, and initial settings defaults. |
| `seed.sql` | Demo data with realistic customers, transactions (Paid, Pending, Partial), matching payments, and accounts. Uses `CURDATE()` for dynamic relative dates. |
| `README.md` | This documentation guide. |

---

## Database Initialization (Command Line)

### 1. Create the Database and Tables
```bash
# Using MySQL CLI:
mysql -u root -p < database/schema.sql
```

### 2. Populate Demo Data (Development Only)
```bash
# Seed development data:
mysql -u root -p customer_sales_db < database/seed.sql
```

### 3. Alternative: Using the Built-in Web / CLI Installer
You can also run our automated PHP installer script from terminal:
```bash
php bin/setup.php --seed
```
Or open `http://localhost:8000/setup.php` in your browser.

---

## Default Demo Accounts (from `seed.sql`)

| Role | Email | Password | Access Level |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@example.com` | `Admin@123456` | Full system access, settings, reports, user management |
| **Staff** | `staff@example.com` | `Staff@123456` | Customer and transaction management |

> **IMPORTANT**: In production, delete or change these demo credentials immediately using the in-app Profile Settings or the interactive setup tool.

---

## Database Tables Overview

1. **`users`**: Administrative and staff user accounts, hashed credentials, roles, and login timestamps.
2. **`customers`**: Client information (name, phone, email, address, notes, active status).
3. **`transactions`**: Invoices / sales records with customer reference, product/service name, quantity, unit price, sales amount, cost amount, profit amount, paid amount, payment status (`Paid`, `Pending`, `Partial`), payment method, and soft-delete/archive flag.
4. **`payments`**: Detailed ledger of payments received per transaction, allowing accurate partial-payment tracking.
5. **`settings`**: Key-value system configurations (currency symbol, timezone, business name, date format, records per page).
6. **`login_attempts`**: Rate limiting log to thwart brute force login attempts.
7. **`audit_logs`**: System audit trail recording security and data modification events.
