-- ============================================================
-- Analytics Upgrade - Additional Stored Procedures
-- Run AFTER schema.sql (safe to re-run with DROP IF EXISTS)
-- ============================================================
USE smart_expense_tracker;

DELIMITER //

DROP PROCEDURE IF EXISTS sp_monthly_analytics //
CREATE PROCEDURE sp_monthly_analytics(
    IN p_user_id INT,
    IN p_year INT,
    IN p_month INT
)
BEGIN
    SELECT
        COALESCE(SUM(i.amount), 0) AS total_income,
        COALESCE(SUM(e.amount), 0) AS total_expenses,
        COALESCE(SUM(i.amount), 0) - COALESCE(SUM(e.amount), 0) AS total_savings,
        COUNT(DISTINCT e.expense_id) AS transaction_count
    FROM users u
    LEFT JOIN income i ON u.user_id = i.user_id
        AND YEAR(i.income_date) = p_year AND MONTH(i.income_date) = p_month
    LEFT JOIN expenses e ON u.user_id = e.user_id
        AND YEAR(e.expense_date) = p_year AND MONTH(e.expense_date) = p_month
    WHERE u.user_id = p_user_id;
END //

DROP PROCEDURE IF EXISTS sp_highest_spending_category //
CREATE PROCEDURE sp_highest_spending_category(
    IN p_user_id INT,
    IN p_year INT,
    IN p_month INT
)
BEGIN
    SELECT c.category_name, SUM(e.amount) AS total,
           ROUND(SUM(e.amount) * 100.0 / NULLIF(
               (SELECT SUM(amount) FROM expenses
                WHERE user_id = p_user_id
                  AND YEAR(expense_date) = p_year AND MONTH(expense_date) = p_month), 0), 2) AS pct
    FROM expenses e
    INNER JOIN categories c ON e.category_id = c.category_id
    WHERE e.user_id = p_user_id
      AND YEAR(e.expense_date) = p_year AND MONTH(e.expense_date) = p_month
    GROUP BY c.category_id, c.category_name
    ORDER BY total DESC
    LIMIT 1;
END //

DROP PROCEDURE IF EXISTS sp_expense_comparison //
CREATE PROCEDURE sp_expense_comparison(
    IN p_user_id INT,
    IN p_year INT,
    IN p_month INT
)
BEGIN
    SELECT
        COALESCE(SUM(CASE WHEN YEAR(expense_date)=p_year AND MONTH(expense_date)=p_month THEN amount END), 0) AS current_month,
        COALESCE(SUM(CASE WHEN (p_month=1 AND YEAR(expense_date)=p_year-1 AND MONTH(expense_date)=12)
            OR (p_month>1 AND YEAR(expense_date)=p_year AND MONTH(expense_date)=p_month-1) THEN amount END), 0) AS previous_month
    FROM expenses
    WHERE user_id = p_user_id;
END //

DROP PROCEDURE IF EXISTS sp_budget_tracking //
CREATE PROCEDURE sp_budget_tracking(
    IN p_user_id INT,
    IN p_year INT,
    IN p_month INT
)
BEGIN
    SELECT b.budget_id, b.category_id, c.category_name, b.amount AS budget_amount,
        COALESCE((
            SELECT SUM(e.amount) FROM expenses e
            WHERE e.user_id = b.user_id
              AND (b.category_id IS NULL OR e.category_id = b.category_id)
              AND YEAR(e.expense_date) = p_year AND MONTH(e.expense_date) = p_month
        ), 0) AS spent_amount,
        ROUND(COALESCE((
            SELECT SUM(e.amount) FROM expenses e
            WHERE e.user_id = b.user_id
              AND (b.category_id IS NULL OR e.category_id = b.category_id)
              AND YEAR(e.expense_date) = p_year AND MONTH(e.expense_date) = p_month
        ), 0) * 100.0 / NULLIF(b.amount, 0), 1) AS utilization_pct
    FROM budgets b
    LEFT JOIN categories c ON b.category_id = c.category_id
    WHERE b.user_id = p_user_id AND b.budget_year = p_year AND b.budget_month = p_month
    ORDER BY utilization_pct DESC;
END //

DROP PROCEDURE IF EXISTS sp_weekday_weekend_analysis //
CREATE PROCEDURE sp_weekday_weekend_analysis(
    IN p_user_id INT,
    IN p_year INT,
    IN p_month INT
)
BEGIN
    SELECT
        SUM(CASE WHEN DAYOFWEEK(expense_date) IN (1,7) THEN amount ELSE 0 END) AS weekend_total,
        SUM(CASE WHEN DAYOFWEEK(expense_date) NOT IN (1,7) THEN amount ELSE 0 END) AS weekday_total,
        COUNT(CASE WHEN DAYOFWEEK(expense_date) IN (1,7) THEN 1 END) AS weekend_count,
        COUNT(CASE WHEN DAYOFWEEK(expense_date) NOT IN (1,7) THEN 1 END) AS weekday_count
    FROM expenses
    WHERE user_id = p_user_id
      AND YEAR(expense_date) = p_year AND MONTH(expense_date) = p_month;

    SELECT DAYNAME(expense_date) AS day_name, DAYOFWEEK(expense_date) AS dow,
           SUM(amount) AS total, COUNT(*) AS txn_count
    FROM expenses
    WHERE user_id = p_user_id
      AND YEAR(expense_date) = p_year AND MONTH(expense_date) = p_month
    GROUP BY DAYOFWEEK(expense_date), DAYNAME(expense_date)
    ORDER BY dow;
END //

DROP PROCEDURE IF EXISTS sp_savings_prediction //
CREATE PROCEDURE sp_savings_prediction(
    IN p_user_id INT,
    IN p_year INT,
    IN p_month INT
)
BEGIN
    SELECT c.category_name, SUM(e.amount) AS category_total
    FROM expenses e
    INNER JOIN categories c ON e.category_id = c.category_id
    WHERE e.user_id = p_user_id
      AND YEAR(e.expense_date) = p_year AND MONTH(e.expense_date) = p_month
    GROUP BY c.category_id, c.category_name
    HAVING category_total > 0
    ORDER BY category_total DESC
    LIMIT 5;
END //

DELIMITER ;
