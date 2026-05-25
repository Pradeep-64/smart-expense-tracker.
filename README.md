# Smart Expense Tracker

**Multi-User Financial Analytics & Admin Monitoring System**

A professional full-stack DBMS project built with PHP, MySQL, HTML, CSS, JavaScript, Bootstrap, and Chart.js — designed for XAMPP.

---

## Features Overview

### User Panel
- Register, login, logout (sessions + password hashing)
- **AI Analytics Dashboard** — animated KPIs, 8+ chart types, rule-based recommendations, savings predictions, weekday/weekend analysis
- Dashboard with income, expenses, balance, savings, categories
- Income & expense CRUD with search/filter
- Monthly & category-wise budgets with exceed alerts
- Analytics, reports (daily/weekly/monthly/yearly)
- Chart.js visualizations (6 chart types)
- Smart SQL-driven suggestions
- Export PDF / Excel (CSV) / Print

### Admin Panel
- Separate admin login (single admin account)
- User management (search, filter, block, edit, delete)
- System financial monitoring
- View any user's full financial data & charts
- Activity logs
- System-wide analytics

### DBMS Concepts
| Concept | Implementation |
|---------|----------------|
| Tables | admin, users, income, expenses, categories, budgets, notifications, activity_logs |
| Views | user_financial_summary, monthly_expense_summary, category_analysis, savings_analysis |
| Stored Procedures | sp_monthly_report, sp_calculate_savings, sp_expense_analysis, sp_user_financial_summary |
| Triggers | Budget exceed alerts, activity logging, large expense notifications |
| Constraints | PK, FK, UNIQUE, NOT NULL, CASCADE DELETE |
| SQL | INNER/LEFT/RIGHT JOIN, GROUP BY, HAVING, aggregates, nested & correlated subqueries |

---

## Requirements

- XAMPP (Apache + MySQL + PHP 8.0+)
- Web browser (Chrome recommended)
- phpMyAdmin (included in XAMPP)

---

## Installation (XAMPP)

### Step 1: Copy Project
Copy the `smart-expense-tracker` folder to:

```
C:\xampp\htdocs\smart-expense-tracker
```

### Step 2: Start XAMPP
- Open **XAMPP Control Panel**
- Start **Apache** and **MySQL**

### Step 3: Import Database
1. Open `http://localhost/phpmyadmin`
2. Click **Import**
3. Import `database/schema.sql` (creates DB + tables + views + procedures + triggers)
4. Import `database/dummy_data.sql` (sample users & transactions)
5. *(Optional)* Import `database/analytics_upgrade.sql` for extra analytics stored procedures

### Step 4: Set Passwords
Visit once:

```
http://localhost/smart-expense-tracker/database/install.php
```

This sets correct bcrypt passwords. **Delete `database/install.php` after running.**

### Step 5: Configure (if needed)
Edit `config/database.php` if MySQL credentials differ:

```php
define('DB_USER', 'root');
define('DB_PASS', '');
```

Edit `config/constants.php` if folder name differs:

```php
define('BASE_URL', '/smart-expense-tracker');
```

### Step 6: Access Application

| URL | Description |
|-----|-------------|
| http://localhost/smart-expense-tracker/ | Home |
| http://localhost/smart-expense-tracker/user/login.php | User Login |
| http://localhost/smart-expense-tracker/admin/login.php | Admin Login |

---

## Default Credentials

| Role | Username/Email | Password |
|------|----------------|----------|
| Admin | `admin` | `Admin@123` |
| User | `rahul@demo.com` | `password123` |
| User | `priya@demo.com` | `password123` |
| User | `amit@demo.com` | `password123` |
| User | `sneha@demo.com` | `password123` |

---

## Project Structure

```
smart-expense-tracker/
├── admin/              # Admin panel pages
├── user/               # User panel pages
├── config/             # Database & session config
├── includes/           # Reusable PHP (auth, functions, sidebars)
├── assets/css/         # Styles (dark/light theme)
├── assets/js/          # Theme, charts, animations
├── charts/             # Chart.js JSON API endpoints
├── reports/            # PDF & CSV export
├── database/           # schema.sql, dummy_data.sql, install.php
├── index.php           # Landing page
└── README.md
```

---

## Security Features

- `password_hash()` / `password_verify()` (bcrypt)
- PDO prepared statements (SQL injection prevention)
- Session timeout (1 hour)
- Role-based access control
- HTTP-only session cookies
- Users can only access their own data

---

## Viva / Demo Tips

1. **Show phpMyAdmin**: Tables, Views, Procedures, Triggers
2. **Add expense over budget** → triggers create notification
3. **Run in SQL tab**: `CALL sp_expense_analysis(1, 2025, 2);`
4. **Show Views**: `SELECT * FROM user_financial_summary;`
5. **Admin panel**: Monitor all users, view Rahul's charts
6. **Export**: Monthly report as PDF/Excel

---

## Troubleshooting

| Issue | Solution |
|-------|----------|
| **Blank white page** | Open `health.php` — usually missing `sanitize()` bootstrap (fixed in v1.0.1) or PHP fatal error. Ensure project is in `htdocs` and Apache is running. |
| Database connection failed | Import schema.sql; check MySQL is running |
| Login fails | Run `database/install.php` |
| Blank charts | Check browser console; ensure logged in |
| CSS not loading | `BASE_URL` is auto-detected; if wrong, check folder path under `htdocs` |

### Health check URL
```
http://localhost/smart-expense-tracker/health.php
```

---

## License

Educational / Academic Project — Free to use for learning and portfolio.

**Author:** DBMS Full-Stack Project  
**Version:** 1.0.0
