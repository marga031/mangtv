-- Synthetic demo data only; it is not part of the recovered business records.
-- Intended for an isolated copy of laundry_management_recovered.sql, not production.
-- Uses a reserved synthetic customer_id=18 and the recovered dump's slot_id=8 and service_id=1.
-- Inserts one completed reservation and its paid payment for each month from Dec 2024 through Nov 2026.
-- Importing this file changes sales analytics and should be done only in a disposable demo database.

INSERT INTO `customers` (
    `customer_id`, `full_name`, `phone`, `email`, `address`, `profile_picture_path`,
    `created_at`, `updated_at`
) VALUES (
    18, 'Synthetic Forecast Demo Customer', '0000000000',
    'sales-forecast-demo@example.test', NULL, NULL,
    '2024-12-15 12:00:00', '2024-12-15 12:00:00'
);

INSERT INTO `reservations` (
    `customer_id`, `slot_id`, `reservation_code`, `reservation_date`, `notes`,
    `status`, `created_at`, `updated_at`, `slot_date`, `slot_number`, `service_id`,
    `service_name_snapshot`, `laundry_type`, `weight_kg`, `service_price`,
    `rush_charge`, `total_price`, `completed_at`
) VALUES
(18, 8, 'RSV-SYNTH24-202412', '2024-12-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2024-12-15 13:00:00', '2024-12-15 14:00:00', '2024-12-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1200.00, 0.00, 1200.00, '2024-12-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202501', '2025-01-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-01-15 13:00:00', '2025-01-15 14:00:00', '2025-01-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1300.00, 0.00, 1300.00, '2025-01-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202502', '2025-02-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-02-15 13:00:00', '2025-02-15 14:00:00', '2025-02-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1350.00, 0.00, 1350.00, '2025-02-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202503', '2025-03-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-03-15 13:00:00', '2025-03-15 14:00:00', '2025-03-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1450.00, 0.00, 1450.00, '2025-03-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202504', '2025-04-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-04-15 13:00:00', '2025-04-15 14:00:00', '2025-04-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1550.00, 0.00, 1550.00, '2025-04-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202505', '2025-05-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-05-15 13:00:00', '2025-05-15 14:00:00', '2025-05-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1500.00, 0.00, 1500.00, '2025-05-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202506', '2025-06-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-06-15 13:00:00', '2025-06-15 14:00:00', '2025-06-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1650.00, 0.00, 1650.00, '2025-06-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202507', '2025-07-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-07-15 13:00:00', '2025-07-15 14:00:00', '2025-07-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1750.00, 0.00, 1750.00, '2025-07-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202508', '2025-08-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-08-15 13:00:00', '2025-08-15 14:00:00', '2025-08-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1700.00, 0.00, 1700.00, '2025-08-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202509', '2025-09-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-09-15 13:00:00', '2025-09-15 14:00:00', '2025-09-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1850.00, 0.00, 1850.00, '2025-09-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202510', '2025-10-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-10-15 13:00:00', '2025-10-15 14:00:00', '2025-10-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 1950.00, 0.00, 1950.00, '2025-10-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202511', '2025-11-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-11-15 13:00:00', '2025-11-15 14:00:00', '2025-11-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2050.00, 0.00, 2050.00, '2025-11-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202512', '2025-12-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2025-12-15 13:00:00', '2025-12-15 14:00:00', '2025-12-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2100.00, 0.00, 2100.00, '2025-12-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202601', '2026-01-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-01-15 13:00:00', '2026-01-15 14:00:00', '2026-01-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2200.00, 0.00, 2200.00, '2026-01-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202602', '2026-02-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-02-15 13:00:00', '2026-02-15 14:00:00', '2026-02-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2300.00, 0.00, 2300.00, '2026-02-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202603', '2026-03-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-03-15 13:00:00', '2026-03-15 14:00:00', '2026-03-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2250.00, 0.00, 2250.00, '2026-03-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202604', '2026-04-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-04-15 13:00:00', '2026-04-15 14:00:00', '2026-04-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2400.00, 0.00, 2400.00, '2026-04-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202605', '2026-05-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-05-15 13:00:00', '2026-05-15 14:00:00', '2026-05-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2500.00, 0.00, 2500.00, '2026-05-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202606', '2026-06-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-06-15 13:00:00', '2026-06-15 14:00:00', '2026-06-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2600.00, 0.00, 2600.00, '2026-06-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202607', '2026-07-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-07-15 13:00:00', '2026-07-15 14:00:00', '2026-07-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2550.00, 0.00, 2550.00, '2026-07-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202608', '2026-08-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-08-15 13:00:00', '2026-08-15 14:00:00', '2026-08-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2700.00, 0.00, 2700.00, '2026-08-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202609', '2026-09-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-09-15 13:00:00', '2026-09-15 14:00:00', '2026-09-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2800.00, 0.00, 2800.00, '2026-09-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202610', '2026-10-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-10-15 13:00:00', '2026-10-15 14:00:00', '2026-10-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 2900.00, 0.00, 2900.00, '2026-10-15 14:00:00'),
(18, 8, 'RSV-SYNTH24-202611', '2026-11-15 13:00:00', 'Synthetic 24-month sales forecast demo; not a real sale.', 'completed', '2026-11-15 13:00:00', '2026-11-15 14:00:00', '2026-11-15', 1, 1, 'Regular Wash', 'Everyday clothes', 7.00, 3000.00, 0.00, 3000.00, '2026-11-15 14:00:00');

INSERT INTO `payments` (
    `payment_reference`, `payment_type`, `payment_method`, `amount`,
    `payment_status`, `paid_at`, `received_by`, `notes`, `created_at`, `reservation_id`
)
SELECT
    REPLACE(`reservation_code`, 'RSV-SYNTH24-', 'PAY-SYNTH24-'),
    'full_payment',
    'cash',
    `total_price`,
    'paid',
    DATE_ADD(`completed_at`, INTERVAL 1 HOUR),
    NULL,
    'Synthetic 24-month sales forecast demo; not a real sale.',
    `created_at`,
    `reservation_id`
FROM `reservations`
WHERE `reservation_code` LIKE 'RSV-SYNTH24-%';
