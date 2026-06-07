# InvenTrack — Simple Inventory System
## Setup Guide

---

## Requirements
- PHP 7.4+ (or PHP 8.x)
- MySQL 5.7+ (or MariaDB 10+)
- Web server: Apache (XAMPP/WAMP) or Nginx

---

## Quick Setup (XAMPP/WAMP)

### Step 1 — Copy the project
Place the `inventory-system` folder into:
- XAMPP → `C:/xampp/htdocs/inventory-system`
- WAMP  → `C:/wamp64/www/inventory-system`

### Step 2 — Create the database
1. Open phpMyAdmin (`http://localhost/phpmyadmin`)
2. Click **New** → name it `inventory_db` → click **Create**
3. Click **Import** tab → choose `database.sql` → click **Go**

### Step 3 — Configure database connection
Open `includes/config.php` and update if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');        // your MySQL password (empty for XAMPP default)
define('DB_NAME', 'inventory_db');
```

### Step 4 — Open in browser
Visit: `http://localhost/inventory-system`

---

## Default Login
| Field    | Value      |
|----------|------------|
| Username | `admin`    |
| Password | `admin123` |

---

## File Structure
```
inventory-system/
├── index.php              ← Dashboard
├── login.php              ← Login page
├── logout.php             ← Logout handler
├── database.sql           ← Database setup
├── includes/
│   ├── config.php         ← DB connection & session
│   ├── functions.php      ← Helper functions
│   ├── header.php         ← Sidebar + navbar
│   └── footer.php         ← Scripts + closing tags
├── pages/
│   ├── products.php       ← Product CRUD
│   ├── categories.php     ← Category CRUD
│   ├── reports.php        ← Reports & analytics
│   └── settings.php       ← Profile & password
├── ajax/
│   ├── delete_product.php ← AJAX product delete
│   ├── delete_category.php← AJAX category delete
│   ├── get_stats.php      ← AJAX stats
│   └── export.php         ← CSV export
└── assets/
    ├── css/style.css      ← All styles
    └── js/app.js          ← All JavaScript
```

---

## Features Included
- ✅ Full CRUD (Create, Read, Update, Delete) for Products & Categories
- ✅ Dashboard with summary stats
- ✅ Low stock alerts (< 10 units)
- ✅ Out of stock detection
- ✅ Search & filter products
- ✅ Sortable table columns
- ✅ Pagination
- ✅ AJAX delete (no page reload)
- ✅ Toast notifications
- ✅ Dark mode toggle
- ✅ CSV export (products & reports)
- ✅ Profile & password management
- ✅ Prepared statements (SQL injection protection)
- ✅ Mobile responsive (Bootstrap 5)
- ✅ Delete confirmation modals

---

## Security Notes
- Passwords are hashed using PHP's `password_hash()` (bcrypt)
- All queries use **prepared statements** to prevent SQL injection
- Input is sanitized with `htmlspecialchars()` + `strip_tags()`
- Sessions protect all pages — redirects to login if not authenticated

---

## Troubleshooting

**"Database Connection Failed"** → Check `config.php` credentials and make sure MySQL is running.

**Blank page** → Enable PHP error display: add `error_reporting(E_ALL); ini_set('display_errors', 1);` at the top of `config.php`.

**Session issues** → Make sure your web server has write access to the session temp folder.
