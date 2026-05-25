-- ============================================================
-- Smart Expense Tracker - Database Schema
-- DBMS Project: Views, Procedures, Triggers, Constraints
-- Import via phpMyAdmin or: mysql -u root < schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS smart_expense_tracker
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE smart_expense_tracker;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS budgets;
DROP TABLE IF EXISTS expenses;
DROP TABLE IF EXISTS income;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS admin;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- ADMIN TABLE (single admin account)
-- ------------------------------------------------------------
CREATE TABLE admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- USERS TABLE
-- ------------------------------------------------------------
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NULL,
    is_blocked TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_email (email),
    INDEX idx_users_blocked (is_blocked)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- CATEGORIES TABLE (reference data)
-- ------------------------------------------------------------
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- INCOME TABLE
-- ------------------------------------------------------------
CREATE TABLE income (
    income_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    income_source VARCHAR(100) NOT NULL,
    amount DECIMAL(12,2) NOT NULL CHECK (amount >= 0),
    income_date DATE NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_income_user (user_id),
    INDEX idx_income_date (income_date)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- EXPENSES TABLE
-- ------------------------------------------------------------
CREATE TABLE expenses (
    expense_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL CHECK (amount >= 0),
    payment_method ENUM('Cash','UPI','Debit Card','Credit Card','Net Banking') NOT NULL,
    expense_date DATE NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE RESTRICT,
    INDEX idx_expense_user (user_id),
    INDEX idx_expense_date (expense_date),
    INDEX idx_expense_category (category_id),
    INDEX idx_expense_payment (payment_method)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- BUDGETS TABLE (monthly + category-wise)
-- ------------------------------------------------------------
CREATE TABLE budgets (
    budget_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NULL,
    budget_month INT NOT NULL,
    budget_year INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL CHECK (amount > 0),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE,
    UNIQUE KEY uk_user_month_category (user_id, budget_month, budget_year, category_id),
    INDEX idx_budget_user (user_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- NOTIFICATIONS TABLE
-- ------------------------------------------------------------
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    notification_type ENUM('budget_alert','info','warning','success') DEFAULT 'info',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_notif_user (user_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ACTIVITY LOGS TABLE
-- ------------------------------------------------------------
CREATE TABLE activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    admin_id INT NULL,
    action_type VARCHAR(50) NOT NULL,
    action_description TEXT NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (admin_id) REFERENCES admin(admin_id) ON DELETE SET NULL,
    INDEX idx_log_user (user_id),
    INDEX idx_log_created (created_at)
) ENGINE=InnoDB;

-- ============================================================
-- SQL VIEWS
-- ============================================================

CREATE OR REPLACE VIEW user_financial_summary AS
SELECT 
    u.user_id,
    u.full_name,
    u.email,
    COALESCE(inc.total_income, 0) AS total_income,
    COALESCE(exp.total_expenses, 0) AS total_expenses,
    COALESCE(inc.total_income, 0) - COALESCE(exp.total_expenses, 0) AS balance,
    COALESCE(exp.transaction_count, 0) AS expense_count,
    u.created_at AS member_since
FROM users u
LEFT JOIN (
    SELECT user_id, SUM(amount) AS total_income
    FROM income
    GROUP BY user_id
) inc ON u.user_id = inc.user_id
LEFT JOIN (
    SELECT user_id, SUM(amount) AS total_expenses, COUNT(*) AS transaction_count
    FROM expenses
    GROUP BY user_id
) exp ON u.user_id = exp.user_id;

CREATE OR REPLACE VIEW monthly_expense_summary AS
SELECT 
    e.user_id,
    YEAR(e.expense_date) AS expense_year,
    MONTH(e.expense_date) AS expense_month,
    SUM(e.amount) AS total_expenses,
    COUNT(*) AS expense_count,
    AVG(e.amount) AS avg_expense
FROM expenses e
GROUP BY e.user_id, YEAR(e.expense_date), MONTH(e.expense_date);

CREATE OR REPLACE VIEW category_analysis AS
SELECT 
    e.user_id,
    c.category_id,
    c.category_name,
    SUM(e.amount) AS total_spent,
    COUNT(*) AS transaction_count,
    ROUND(SUM(e.amount) * 100.0 / NULLIF(
        (SELECT SUM(amount) FROM expenses ex WHERE ex.user_id = e.user_id), 0
    ), 2) AS percentage_of_total
FROM expenses e
INNER JOIN categories c ON e.category_id = c.category_id
GROUP BY e.user_id, c.category_id, c.category_name;

CREATE OR REPLACE VIEW savings_analysis AS
SELECT 
    u.user_id,
    YEAR(COALESCE(i.income_date, e.expense_date)) AS yr,
    MONTH(COALESCE(i.income_date, e.expense_date)) AS mn,
    COALESCE(SUM(i.amount), 0) AS monthly_income,
    COALESCE(SUM(e.amount), 0) AS monthly_expenses,
    COALESCE(SUM(i.amount), 0) - COALESCE(SUM(e.amount), 0) AS monthly_savings
FROM users u
LEFT JOIN income i ON u.user_id = i.user_id
LEFT JOIN expenses e ON u.user_id = e.user_id 
    AND YEAR(i.income_date) = YEAR(e.expense_date) 
    AND MONTH(i.income_date) = MONTH(e.expense_date)
GROUP BY u.user_id, yr, mn;

-- ============================================================
-- STORED PROCEDURES
-- ============================================================

DELIMITER //

CREATE PROCEDURE sp_monthly_report(
    IN p_user_id INT,
    IN p_year INT,
    IN p_month INT
)
BEGIN
    SELECT 
        'Income' AS record_type,
        i.income_source AS label,
        i.amount,
        i.income_date AS record_date,
        i.description
    FROM income i
    WHERE i.user_id = p_user_id 
      AND YEAR(i.income_date) = p_year 
      AND MONTH(i.income_date) = p_month
    UNION ALL
    SELECT 
        'Expense' AS record_type,
        c.category_name AS label,
        e.amount,
        e.expense_date AS record_date,
        e.description
    FROM expenses e
    INNER JOIN categories c ON e.category_id = c.category_id
    WHERE e.user_id = p_user_id 
      AND YEAR(e.expense_date) = p_year 
      AND MONTH(e.expense_date) = p_month
    ORDER BY record_date DESC;
END //

CREATE PROCEDURE sp_calculate_savings(
    IN p_user_id INT,
    IN p_year INT,
    IN p_month INT,
    OUT p_income DECIMAL(12,2),
    OUT p_expenses DECIMAL(12,2),
    OUT p_savings DECIMAL(12,2)
)
BEGIN
    SELECT COALESCE(SUM(amount), 0) INTO p_income
    FROM income
    WHERE user_id = p_user_id 
      AND YEAR(income_date) = p_year 
      AND MONTH(income_date) = p_month;

    SELECT COALESCE(SUM(amount), 0) INTO p_expenses
    FROM expenses
    WHERE user_id = p_user_id 
      AND YEAR(expense_date) = p_year 
      AND MONTH(expense_date) = p_month;

    SET p_savings = p_income - p_expenses;
END //

CREATE PROCEDURE sp_expense_analysis(
    IN p_user_id INT,
    IN p_year INT,
    IN p_month INT
)
BEGIN
    SELECT 
        c.category_name,
        SUM(e.amount) AS total,
        COUNT(*) AS cnt,
        ROUND(SUM(e.amount) * 100.0 / NULLIF(
            (SELECT SUM(amount) FROM expenses 
             WHERE user_id = p_user_id 
               AND YEAR(expense_date) = p_year 
               AND MONTH(expense_date) = p_month), 0
        ), 2) AS pct
    FROM expenses e
    INNER JOIN categories c ON e.category_id = c.category_id
    WHERE e.user_id = p_user_id
      AND YEAR(e.expense_date) = p_year
      AND MONTH(e.expense_date) = p_month
    GROUP BY c.category_id, c.category_name
    HAVING total > 0
    ORDER BY total DESC;
END //

CREATE PROCEDURE sp_user_financial_summary(IN p_user_id INT)
BEGIN
    SELECT * FROM user_financial_summary WHERE user_id = p_user_id;
    
    SELECT * FROM monthly_expense_summary 
    WHERE user_id = p_user_id 
    ORDER BY expense_year DESC, expense_month DESC 
    LIMIT 12;
    
    SELECT * FROM category_analysis 
    WHERE user_id = p_user_id 
    ORDER BY total_spent DESC;
END //

DELIMITER ;

-- ============================================================
-- TRIGGERS
-- ============================================================

DELIMITER //

-- Budget exceed alert on expense insert
CREATE TRIGGER tr_expense_budget_check
AFTER INSERT ON expenses
FOR EACH ROW
BEGIN
    DECLARE v_budget DECIMAL(12,2);
    DECLARE v_spent DECIMAL(12,2);
    DECLARE v_monthly_budget DECIMAL(12,2);
    DECLARE v_monthly_spent DECIMAL(12,2);

    SELECT COALESCE(SUM(amount), 0) INTO v_budget
    FROM budgets
    WHERE user_id = NEW.user_id
      AND category_id = NEW.category_id
      AND budget_month = MONTH(NEW.expense_date)
      AND budget_year = YEAR(NEW.expense_date);

    IF v_budget > 0 THEN
        SELECT COALESCE(SUM(amount), 0) INTO v_spent
        FROM expenses
        WHERE user_id = NEW.user_id
          AND category_id = NEW.category_id
          AND MONTH(expense_date) = MONTH(NEW.expense_date)
          AND YEAR(expense_date) = YEAR(NEW.expense_date);

        IF v_spent > v_budget THEN
            INSERT INTO notifications (user_id, title, message, notification_type)
            VALUES (
                NEW.user_id,
                'Budget Exceeded',
                CONCAT('Category budget exceeded! Spent: ', v_spent, ' / Budget: ', v_budget),
                'budget_alert'
            );
        END IF;
    END IF;

    SELECT COALESCE(SUM(amount), 0) INTO v_monthly_budget
    FROM budgets
    WHERE user_id = NEW.user_id
      AND category_id IS NULL
      AND budget_month = MONTH(NEW.expense_date)
      AND budget_year = YEAR(NEW.expense_date);

    IF v_monthly_budget > 0 THEN
        SELECT COALESCE(SUM(amount), 0) INTO v_monthly_spent
        FROM expenses
        WHERE user_id = NEW.user_id
          AND MONTH(expense_date) = MONTH(NEW.expense_date)
          AND YEAR(expense_date) = YEAR(NEW.expense_date);

        IF v_monthly_spent > v_monthly_budget THEN
            INSERT INTO notifications (user_id, title, message, notification_type)
            VALUES (
                NEW.user_id,
                'Monthly Budget Exceeded',
                CONCAT('Monthly budget exceeded! Spent: ', v_monthly_spent, ' / Budget: ', v_monthly_budget),
                'budget_alert'
            );
        END IF;
    END IF;
END //

-- Activity log on expense insert
CREATE TRIGGER tr_expense_activity_log
AFTER INSERT ON expenses
FOR EACH ROW
BEGIN
    INSERT INTO activity_logs (user_id, action_type, action_description)
    VALUES (
        NEW.user_id,
        'EXPENSE_ADD',
        CONCAT('Added expense of ', NEW.amount, ' on ', NEW.expense_date)
    );
END //

-- Activity log on income insert
CREATE TRIGGER tr_income_activity_log
AFTER INSERT ON income
FOR EACH ROW
BEGIN
    INSERT INTO activity_logs (user_id, action_type, action_description)
    VALUES (
        NEW.user_id,
        'INCOME_ADD',
        CONCAT('Added income of ', NEW.amount, ' on ', NEW.income_date)
    );
END //

-- Notify on large expense (> 5000)
CREATE TRIGGER tr_large_expense_notify
AFTER INSERT ON expenses
FOR EACH ROW
BEGIN
    IF NEW.amount >= 5000 THEN
        INSERT INTO notifications (user_id, title, message, notification_type)
        VALUES (
            NEW.user_id,
            'Large Expense Alert',
            CONCAT('A large expense of ', NEW.amount, ' was recorded.'),
            'warning'
        );
    END IF;
END //

DELIMITER ;
