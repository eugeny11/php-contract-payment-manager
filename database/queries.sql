-- ==========================================
-- Contract & Payment Manager
-- Business queries and financial reporting
-- ==========================================


-- 1. Retrieve all contracts with customer details

SELECT
    c.id,
    c.contract_number,
    c.title,
    u.name AS customer_name,
    u.email,
    c.total_amount,
    c.currency,
    c.status
FROM contracts AS c
INNER JOIN users AS u
    ON u.id = c.user_id
ORDER BY c.created_at DESC, c.id DESC;


-- 2. Retrieve active contracts for a specific customer

SELECT
    id,
    contract_number,
    title,
    total_amount,
    currency,
    status
FROM contracts
WHERE user_id = 1
    AND status = 'active'
ORDER BY id DESC;


-- 3. Calculate paid amount and outstanding balance
-- for each active contract

SELECT
    c.id,
    c.contract_number,
    c.total_amount,
    c.currency,

    COALESCE(SUM(p.amount), 0) AS paid_amount,

    c.total_amount -
        COALESCE(SUM(p.amount), 0) AS outstanding_amount

FROM contracts AS c

LEFT JOIN payments AS p
    ON p.contract_id = c.id
    AND p.status = 'paid'

WHERE c.status = 'active'

GROUP BY
    c.id,
    c.contract_number,
    c.total_amount,
    c.currency;


-- 4. Calculate payment progress for each active contract

SELECT
    c.contract_number,
    c.total_amount,
    c.currency,

    COALESCE(SUM(p.amount), 0) AS paid_amount,

    ROUND(
        COALESCE(SUM(p.amount), 0)
        / c.total_amount * 100,
        2
    ) AS payment_progress

FROM contracts AS c

LEFT JOIN payments AS p
    ON p.contract_id = c.id
    AND p.status = 'paid'

WHERE c.status = 'active'

GROUP BY
    c.id,
    c.contract_number,
    c.total_amount,
    c.currency;


-- 5. Retrieve payment history for a specific customer

SELECT
    p.reference,
    c.contract_number,
    p.amount,
    c.currency,
    p.status,
    p.paid_at,
    p.created_at

FROM payments AS p

INNER JOIN contracts AS c
    ON c.id = p.contract_id

WHERE c.user_id = 1

ORDER BY p.created_at DESC, p.id DESC;


-- 6. Calculate payment statistics by status and currency

SELECT
    p.status,
    c.currency,
    COUNT(*) AS payment_count,
    SUM(p.amount) AS total_amount

FROM payments AS p

INNER JOIN contracts AS c
    ON c.id = p.contract_id

GROUP BY p.status, c.currency

ORDER BY c.currency, p.status;


-- 7. Calculate customer financial summaries
-- Only active contracts are included in outstanding balances

SELECT
    u.id,
    u.name AS customer_name,
    c.currency,

    COUNT(c.id) AS active_contracts,

    SUM(c.total_amount) AS total_contract_amount,

    SUM(
        COALESCE(p.paid_amount, 0)
    ) AS total_paid,

    SUM(
        c.total_amount - COALESCE(p.paid_amount, 0)
    ) AS total_outstanding

FROM users AS u

INNER JOIN contracts AS c
    ON c.user_id = u.id

LEFT JOIN (
    SELECT
        contract_id,
        SUM(amount) AS paid_amount
    FROM payments
    WHERE status = 'paid'
    GROUP BY contract_id
) AS p
    ON p.contract_id = c.id

WHERE c.status = 'active'

GROUP BY u.id, u.name, c.currency;


-- 8. Retrieve pending payments

SELECT
    p.id,
    p.reference,
    c.contract_number,
    u.name AS customer_name,
    p.amount,
    c.currency,
    p.created_at

FROM payments AS p

INNER JOIN contracts AS c
    ON c.id = p.contract_id

INNER JOIN users AS u
    ON u.id = c.user_id

WHERE p.status = 'pending'
    AND c.status = 'active'

ORDER BY p.created_at ASC, p.id ASC;


-- 9. Generate monthly payment revenue report

SELECT
    DATE_FORMAT(p.paid_at, '%Y-%m') AS payment_month,
    c.currency,
    COUNT(*) AS payment_count,
    SUM(p.amount) AS total_received

FROM payments AS p

INNER JOIN contracts AS c
    ON c.id = p.contract_id

WHERE p.status = 'paid'

GROUP BY
    DATE_FORMAT(p.paid_at, '%Y-%m'),
    c.currency

ORDER BY payment_month DESC, c.currency;


-- 10. Classify active contracts by payment status

SELECT
    c.contract_number,
    c.total_amount,
    c.currency,

    COALESCE(SUM(p.amount), 0) AS paid_amount,

    CASE
        WHEN COALESCE(SUM(p.amount), 0) > c.total_amount
            THEN 'Overpaid'

        WHEN COALESCE(SUM(p.amount), 0) = c.total_amount
            THEN 'Fully paid'

        WHEN COALESCE(SUM(p.amount), 0) > 0
            THEN 'Partially paid'

        ELSE 'Unpaid'

    END AS payment_state

FROM contracts AS c

LEFT JOIN payments AS p
    ON p.contract_id = c.id
    AND p.status = 'paid'

WHERE c.status = 'active'

GROUP BY
    c.id,
    c.contract_number,
    c.total_amount,
    c.currency;