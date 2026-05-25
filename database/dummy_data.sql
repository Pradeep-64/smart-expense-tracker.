-- ============================================================
-- Smart Expense Tracker - Dummy Data
-- Run AFTER schema.sql
-- Default Admin: admin / Admin@123
-- Demo Users: password123 for all
-- ============================================================

USE smart_expense_tracker;

-- Admin (password: Admin@123) — bcrypt hash verified for Admin@123
INSERT INTO admin (username, email, password_hash, full_name) VALUES
('admin', 'admin@expensetracker.com', '$2y$10$3pxS3llINjCgESv6xQyKxO00uF.cMjjfrL3GHCAIRrE08LnR/68YS', 'System Administrator');

-- Categories
INSERT INTO categories (category_name, description) VALUES
('Food', 'Groceries and dining'),
('Travel', 'Transport and trips'),
('Rent', 'Housing rent'),
('Shopping', 'Clothing and goods'),
('Bills', 'Utilities and subscriptions'),
('Entertainment', 'Movies, games, leisure'),
('Education', 'Courses and books'),
('Medical', 'Healthcare expenses'),
('Others', 'Miscellaneous');

-- Users (password: password123) — bcrypt hash verified for password123
INSERT INTO users (full_name, email, password_hash, phone) VALUES
('Rahul Sharma', 'rahul@demo.com', '$2y$10$Wfw9yxs1zUEflL0VzwAd5OpcwNOXVo/AACLlyxeVQOm.SwF70qKI6', '9876543210'),
('Priya Patel', 'priya@demo.com', '$2y$10$Wfw9yxs1zUEflL0VzwAd5OpcwNOXVo/AACLlyxeVQOm.SwF70qKI6', '9876543211'),
('Amit Kumar', 'amit@demo.com', '$2y$10$Wfw9yxs1zUEflL0VzwAd5OpcwNOXVo/AACLlyxeVQOm.SwF70qKI6', '9876543212'),
('Sneha Reddy', 'sneha@demo.com', '$2y$10$Wfw9yxs1zUEflL0VzwAd5OpcwNOXVo/AACLlyxeVQOm.SwF70qKI6', '9876543213');

-- Income for User 1 (Rahul)
INSERT INTO income (user_id, income_source, amount, income_date, description) VALUES
(1, 'Salary', 55000.00, '2025-01-01', 'January salary'),
(1, 'Freelance', 8000.00, '2025-01-15', 'Web project'),
(1, 'Salary', 55000.00, '2025-02-01', 'February salary'),
(1, 'Salary', 55000.00, '2025-03-01', 'March salary'),
(1, 'Bonus', 10000.00, '2025-03-20', 'Performance bonus'),
(1, 'Salary', 58000.00, '2025-04-01', 'April salary'),
(1, 'Salary', 58000.00, '2025-05-01', 'May salary');

-- Expenses User 1
INSERT INTO expenses (user_id, category_id, amount, payment_method, expense_date, description) VALUES
(1, 1, 4500.00, 'UPI', '2025-01-05', 'Groceries'),
(1, 3, 15000.00, 'Net Banking', '2025-01-01', 'Rent'),
(1, 5, 2500.00, 'Debit Card', '2025-01-10', 'Electricity'),
(1, 4, 3200.00, 'Credit Card', '2025-01-18', 'Clothes'),
(1, 6, 1500.00, 'UPI', '2025-01-22', 'Netflix & outings'),
(1, 1, 5200.00, 'UPI', '2025-02-08', 'Food expenses'),
(1, 3, 15000.00, 'Net Banking', '2025-02-01', 'Rent'),
(1, 2, 4500.00, 'Debit Card', '2025-02-14', 'Train tickets'),
(1, 4, 8500.00, 'Credit Card', '2025-02-20', 'Shopping spree'),
(1, 1, 4800.00, 'Cash', '2025-03-05', 'Groceries'),
(1, 3, 15000.00, 'Net Banking', '2025-03-01', 'Rent'),
(1, 8, 3500.00, 'UPI', '2025-03-12', 'Doctor visit'),
(1, 4, 2800.00, 'UPI', '2025-03-25', 'Online shopping'),
(1, 1, 5100.00, 'UPI', '2025-04-03', 'Food'),
(1, 3, 15500.00, 'Net Banking', '2025-04-01', 'Rent increase'),
(1, 2, 12000.00, 'Credit Card', '2025-04-15', 'Vacation travel'),
(1, 5, 2800.00, 'Debit Card', '2025-04-20', 'Internet & mobile'),
(1, 1, 4900.00, 'UPI', '2025-05-05', 'May groceries'),
(1, 3, 15500.00, 'Net Banking', '2025-05-01', 'Rent'),
(1, 6, 2200.00, 'UPI', '2025-05-10', 'Entertainment');

-- User 2 data
INSERT INTO income (user_id, income_source, amount, income_date, description) VALUES
(2, 'Salary', 45000.00, '2025-01-01', 'January'),
(2, 'Salary', 45000.00, '2025-02-01', 'February'),
(2, 'Salary', 47000.00, '2025-03-01', 'March'),
(2, 'Salary', 47000.00, '2025-04-01', 'April'),
(2, 'Salary', 47000.00, '2025-05-01', 'May');

INSERT INTO expenses (user_id, category_id, amount, payment_method, expense_date, description) VALUES
(2, 1, 3500.00, 'UPI', '2025-01-08', 'Food'),
(2, 3, 12000.00, 'Net Banking', '2025-01-01', 'Rent'),
(2, 7, 5000.00, 'Debit Card', '2025-01-20', 'Online course'),
(2, 1, 3800.00, 'UPI', '2025-02-05', 'Food'),
(2, 3, 12000.00, 'Net Banking', '2025-02-01', 'Rent'),
(2, 4, 6000.00, 'Credit Card', '2025-02-18', 'Shopping'),
(2, 1, 4000.00, 'UPI', '2025-03-06', 'Food'),
(2, 3, 12000.00, 'Net Banking', '2025-03-01', 'Rent'),
(2, 5, 3000.00, 'UPI', '2025-03-15', 'Bills'),
(2, 1, 4200.00, 'UPI', '2025-04-04', 'Food'),
(2, 3, 12500.00, 'Net Banking', '2025-04-01', 'Rent'),
(2, 2, 8000.00, 'Debit Card', '2025-04-20', 'Trip'),
(2, 1, 4100.00, 'UPI', '2025-05-06', 'Food'),
(2, 3, 12500.00, 'Net Banking', '2025-05-01', 'Rent');

-- User 3 & 4 sample data
INSERT INTO income (user_id, income_source, amount, income_date, description) VALUES
(3, 'Salary', 35000.00, '2025-01-01', 'Jan'),
(3, 'Salary', 35000.00, '2025-02-01', 'Feb'),
(3, 'Salary', 36000.00, '2025-03-01', 'Mar'),
(4, 'Salary', 62000.00, '2025-01-01', 'Jan'),
(4, 'Salary', 62000.00, '2025-02-01', 'Feb'),
(4, 'Investment', 15000.00, '2025-03-01', 'Dividends');

INSERT INTO expenses (user_id, category_id, amount, payment_method, expense_date, description) VALUES
(3, 1, 2800.00, 'Cash', '2025-01-10', 'Food'),
(3, 3, 10000.00, 'Net Banking', '2025-01-01', 'Rent'),
(3, 5, 1800.00, 'UPI', '2025-02-05', 'Bills'),
(3, 1, 3000.00, 'UPI', '2025-03-08', 'Food'),
(4, 1, 5500.00, 'UPI', '2025-01-05', 'Food'),
(4, 3, 22000.00, 'Net Banking', '2025-01-01', 'Rent'),
(4, 4, 15000.00, 'Credit Card', '2025-01-25', 'Luxury shopping'),
(4, 2, 25000.00, 'Credit Card', '2025-02-10', 'International trip'),
(4, 6, 5000.00, 'Debit Card', '2025-03-05', 'Entertainment');

-- Budgets
INSERT INTO budgets (user_id, category_id, budget_month, budget_year, amount) VALUES
(1, NULL, 1, 2025, 35000.00),
(1, NULL, 2, 2025, 35000.00),
(1, NULL, 3, 2025, 35000.00),
(1, NULL, 4, 2025, 40000.00),
(1, NULL, 5, 2025, 40000.00),
(1, 4, 2, 2025, 5000.00),
(1, 4, 3, 2025, 5000.00),
(1, 1, 1, 2025, 6000.00),
(1, 1, 2, 2025, 6000.00),
(2, NULL, 1, 2025, 25000.00),
(2, NULL, 2, 2025, 25000.00);

-- Sample notifications
INSERT INTO notifications (user_id, title, message, notification_type) VALUES
(1, 'Welcome', 'Welcome to Smart Expense Tracker!', 'success'),
(2, 'Tip', 'Set a monthly budget to track spending better.', 'info');
