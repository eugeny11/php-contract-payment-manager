START TRANSACTION;

-- Demo users

INSERT INTO users (id, name, email)
VALUES
    (1, 'Alex Morgan', 'alex@example.com'),
    (2, 'Daniel Smith', 'daniel@example.com'),
    (3, 'Emma Wilson', 'emma@example.com');


-- Demo contracts

INSERT INTO contracts (
    id,
    user_id,
    contract_number,
    title,
    total_amount,
    currency,
    status
)
VALUES
    (1, 1, 'CTR-001', 'Website Development',
        3000.00, 'EUR', 'active'),

    (2, 1, 'CTR-002', 'Technical Support',
        600.00, 'EUR', 'completed'),

    (3, 2, 'CTR-003', 'E-commerce Integration',
        2500.00, 'EUR', 'active'),

    (4, 2, 'CTR-004', 'Website Audit',
        450.00, 'EUR', 'draft'),

    (5, 3, 'CTR-005', 'CMS Migration',
        1800.00, 'EUR', 'cancelled');


-- Demo payments

INSERT INTO payments (
    id,
    contract_id,
    reference,
    amount,
    status,
    paid_at
)
VALUES
    (1, 1, 'PAY-001', 1000.00, 'paid',
        '2026-11-01 10:00:00'),

    (2, 1, 'PAY-002', 800.00, 'paid',
        '2026-11-15 12:30:00'),

    (3, 1, 'PAY-003', 1200.00, 'pending',
        NULL),

    (4, 2, 'PAY-004', 600.00, 'paid',
        '2026-11-20 09:00:00'),

    (5, 3, 'PAY-005', 500.00, 'paid',
        '2026-12-01 14:00:00'),

    (6, 3, 'PAY-006', 1000.00, 'failed',
        NULL),

    (7, 5, 'PAY-007', 1800.00, 'cancelled',
        NULL);

COMMIT;