<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        if (! Schema::hasTable('customers') || ! Schema::hasTable('reservations')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `v_customer_history` AS
            SELECT
                `c`.`customer_id` AS `customer_id`,
                `c`.`full_name` AS `full_name`,
                `c`.`phone` AS `phone`,
                `c`.`email` AS `email`,
                `r`.`reservation_id` AS `order_id`,
                `r`.`reservation_code` AS `reference_number`,
                `r`.`reservation_date` AS `received_at`,
                `r`.`weight_kg` AS `weight_kg`,
                `r`.`status` AS `status`,
                `r`.`total_price` AS `total_amount`
            FROM `customers` AS `c`
            LEFT JOIN `reservations` AS `r`
                ON `r`.`customer_id` = `c`.`customer_id`
            SQL);

        if (! Schema::hasTable('payments') || ! Schema::hasColumn('payments', 'reservation_id')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `v_daily_sales` AS
            SELECT
                DATE(`p`.`paid_at`) AS `sale_date`,
                COUNT(DISTINCT CASE
                    WHEN `p`.`payment_status` = 'paid' AND `p`.`payment_type` <> 'refund'
                    THEN `p`.`reservation_id`
                END) AS `orders_paid`,
                SUM(CASE
                    WHEN `p`.`payment_status` = 'paid' AND `p`.`payment_type` <> 'refund'
                    THEN `p`.`amount`
                    ELSE 0
                END) AS `total_sales`
            FROM `payments` AS `p`
            WHERE `p`.`paid_at` IS NOT NULL
            GROUP BY DATE(`p`.`paid_at`)
            SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `v_order_summary` AS
            SELECT
                `r`.`reservation_id` AS `order_id`,
                `r`.`reservation_code` AS `reference_number`,
                `c`.`customer_id` AS `customer_id`,
                `c`.`full_name` AS `customer_name`,
                `c`.`phone` AS `phone`,
                `c`.`email` AS `email`,
                `r`.`weight_kg` AS `weight_kg`,
                `r`.`status` AS `status`,
                CAST(NULL AS DATETIME) AS `estimated_completion`,
                `r`.`reservation_date` AS `estimated_pickup`,
                `r`.`total_price` AS `total_amount`,
                COALESCE(`p`.`amount_paid`, 0) AS `amount_paid`,
                CASE
                    WHEN `r`.`total_price` IS NULL THEN NULL
                    ELSE `r`.`total_price` - COALESCE(`p`.`amount_paid`, 0)
                END AS `balance`
            FROM `reservations` AS `r`
            INNER JOIN `customers` AS `c`
                ON `c`.`customer_id` = `r`.`customer_id`
            LEFT JOIN (
                SELECT
                    `reservation_id`,
                    SUM(`amount`) AS `amount_paid`
                FROM `payments`
                WHERE `payment_status` = 'paid'
                    AND `payment_type` <> 'refund'
                GROUP BY `reservation_id`
            ) AS `p`
                ON `p`.`reservation_id` = `r`.`reservation_id`
            SQL);
    }

    public function down(): void
    {
        // Keep the repaired view because the previous definition references a removed table.
    }
};
