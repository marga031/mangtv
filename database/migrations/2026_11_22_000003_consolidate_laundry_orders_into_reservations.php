<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('laundry_orders')) {
            return;
        }        foreach (['reservations', 'reservation_slots', 'payments', 'customers'] as $requiredTable) {
            if (! Schema::hasTable($requiredTable)) {
                throw new RuntimeException("Cannot consolidate laundry orders because {$requiredTable} is missing.");
            }
        }        $orderColumns = Schema::getColumnListing('laundry_orders');
        $orderIdColumn = $this->firstColumn($orderColumns, ['order_id', 'id']);
        $orderReferenceColumn = $this->firstColumn($orderColumns, ['reference_number', 'order_reference']);
        $paymentColumns = Schema::getColumnListing('payments');
        $paymentIdColumn = $this->firstColumn($paymentColumns, ['payment_id', 'id']);
        $paymentOrderColumn = $this->firstColumn($paymentColumns, ['order_id', 'laundry_order_id']);
        if (! $orderIdColumn || ! $orderReferenceColumn || ! $paymentIdColumn || (! $paymentOrderColumn && ! in_array('reservation_id', $paymentColumns, true))) {
            throw new RuntimeException('Cannot consolidate laundry orders because required legacy identifiers are missing.');
        }        if (! Schema::hasColumn('reservations', 'legacy_order_snapshots')) {
            Schema::table('reservations', function (Blueprint $table): void {
                $table->json('legacy_order_snapshots')->nullable();
            });
        }        $this->preparePaymentColumns($paymentColumns);
        $orderReservationIds = [];
        DB::transaction(function () use ($orderIdColumn, $orderReferenceColumn, $paymentIdColumn, $paymentOrderColumn, &$orderReservationIds): void {
            $orderRows = DB::table('laundry_orders')->orderBy($orderIdColumn)->get();
            $orderGroups = [];
            foreach ($orderRows as $order) {
                $orderId = (int) $order->{$orderIdColumn};
                $reservationId = null;
                if (isset($order->reservation_id) && $order->reservation_id !== null) {
                    $existingReservation = DB::table('reservations')->where('reservation_id', $order->reservation_id)->first();
                    if ($existingReservation) {
                        $reservationId = (int) $existingReservation->reservation_id;
                    }
                }                if ($reservationId === null) {
                    $reservationId = $this->findArchivedReservation($orderId) ?? $this->createLegacyReservation($order, $orderId, $orderReferenceColumn);
                }                $orderReservationIds[$orderId] = $reservationId;
                $orderGroups[$reservationId][] = $order;
            }            foreach ($orderGroups as $reservationId => $orders) {
                $this->copyOrderSnapshots((int) $reservationId, $orders);
            }            $this->movePayments($orderReservationIds, $paymentIdColumn, $paymentOrderColumn);
        });
        $this->addPaymentReservationForeignKey();
        if ($paymentOrderColumn) {
            $this->removeOrderReference('payments', $paymentOrderColumn);
        }        $this->moveNotificationLinks($orderReservationIds);
        $this->dropLegacyChildTables();
        $this->assertNoRemainingOrderForeignKeys();
        Schema::drop('laundry_orders');
    }

    public function down(): void
    {
        throw new RuntimeException('This migration archives laundry order data in reservations and cannot be rolled back automatically.');
    }

    private function preparePaymentColumns(array $existingColumns): void
    {
        $missingColumns = array_diff(['reservation_id', 'payment_reference', 'payment_type', 'payment_method', 'payment_status', 'paid_at'], $existingColumns);
        if ($missingColumns === []) {
            return;
        }        Schema::table('payments', function (Blueprint $table) use ($missingColumns): void {
            if (in_array('reservation_id', $missingColumns, true)) {
                $table->unsignedBigInteger('reservation_id')->nullable();
            }            if (in_array('payment_reference', $missingColumns, true)) {
                $table->string('payment_reference', 50)->nullable();
            }            if (in_array('payment_type', $missingColumns, true)) {
                $table->string('payment_type', 30)->default('additional_payment');
            }            if (in_array('payment_method', $missingColumns, true)) {
                $table->string('payment_method', 30)->default('cash');
            }            if (in_array('payment_status', $missingColumns, true)) {
                $table->string('payment_status', 20)->default('paid');
            }            if (in_array('paid_at', $missingColumns, true)) {
                $table->dateTime('paid_at')->nullable();
            }
        });
    }

    private function createLegacyReservation(object $order, int $orderId, string $referenceColumn): int
    {
        $receivedAt = $order->received_at ?? $order->created_at ?? now()->toDateTimeString();
        $dateTime = Carbon::parse($receivedAt);
        $slotId = $this->createClosedSlot($dateTime);
        $columns = Schema::getColumnListing('reservations');
        $reference = trim((string) ($order->{$referenceColumn} ?? ''));
        $reservationCode = $reference !== '' && mb_strlen($reference) <= 30 ? $reference : 'LEGACY-'.$orderId;
        if (DB::table('reservations')->where('reservation_code', $reservationCode)->exists()) {
            $reservationCode = 'LEGACY-'.$orderId;
        }        if (DB::table('reservations')->where('reservation_code', $reservationCode)->exists()) {
            throw new RuntimeException("Cannot generate a unique reservation code for laundry order {$orderId}.");
        }        $status = match ((string) ($order->status ?? '')) {
            'completed' => 'completed',            'cancelled' => 'cancelled',            'no_show' => 'no_show',            default => 'confirmed',
        };
        $serviceId = $order->service_id ?? null;
        $serviceName = $serviceId !== null && Schema::hasTable('services') ? DB::table('services')->where('service_id', $serviceId)->value('service_name') : null;
        $values = ['customer_id' => $order->customer_id ?? null,            'slot_id' => $slotId,            'reservation_code' => $reservationCode,            'reservation_date' => $dateTime->toDateTimeString(),            'slot_date' => $dateTime->toDateString(),            'slot_number' => null,            'service_id' => $serviceId,            'service_name_snapshot' => $serviceName,            'weight_kg' => $order->weight_kg ?? null,            'service_price' => $order->subtotal ?? null,            'rush_charge' => $order->rush_charge ?? 0,            'total_price' => $order->total_amount ?? null,            'notes' => $order->notes ?? null,            'status' => $status,            'completed_at' => $status === 'completed' ? ($order->completed_at ?? $order->updated_at ?? $receivedAt) : null,            'cancelled_at' => $status === 'cancelled' ? ($order->cancelled_at ?? $order->updated_at ?? $receivedAt) : null,            'created_at' => $order->created_at ?? now(),            'updated_at' => $order->updated_at ?? now(),            'legacy_order_snapshots' => null];
        $values = array_intersect_key($values, array_flip($columns));
        if (empty($values['customer_id']) || ! DB::table('customers')->where('customer_id', $values['customer_id'])->exists()) {
            throw new RuntimeException("Cannot preserve laundry order {$orderId}: its customer record is missing.");
        }

        return (int) DB::table('reservations')->insertGetId($values, 'reservation_id');
    }

    private function findArchivedReservation(int $orderId): ?int
    {
        foreach (DB::table('reservations')->whereNotNull('legacy_order_snapshots')->get() as $reservation) {
            $snapshots = json_decode($reservation->legacy_order_snapshots, true, 512, JSON_THROW_ON_ERROR);
            foreach ($snapshots as $snapshot) {
                if ((int) ($snapshot['order_id'] ?? $snapshot['id'] ?? 0) === $orderId) {
                    return (int) $reservation->reservation_id;
                }
            }
        }

        return null;
    }

    private function createClosedSlot(Carbon $receivedAt): int
    {
        $date = $receivedAt->toDateString();
        $baseMinute = ((int) $receivedAt->format('H') * 60) + (int) $receivedAt->format('i');
        for ($offset = 0; $offset < 1440; $offset++) {
            $minute = ($baseMinute + $offset) % 1440;
            $start = sprintf('%02d:%02d:00', intdiv($minute, 60), $minute % 60);
            $endMinute = $minute + 1;
            if ($endMinute >= 1440) {
                continue;
            }            $end = sprintf('%02d:%02d:00', intdiv($endMinute, 60), $endMinute % 60);
            $exists = DB::table('reservation_slots')->where('slot_date', $date)->where('start_time', $start)->where('end_time', $end)->exists();
            if ($exists) {
                continue;
            }            $values = ['slot_date' => $date,                'start_time' => $start,                'end_time' => $end,                'capacity' => 1,                'reserved_count' => 1,                'status' => 'closed',                'created_at' => now(),                'updated_at' => now()];
            $values = array_intersect_key($values, array_flip(Schema::getColumnListing('reservation_slots')));

            return (int) DB::table('reservation_slots')->insertGetId($values, 'slot_id');
        }        throw new RuntimeException('Cannot create a closed historical slot for a legacy laundry order.');
    }

    private function copyOrderSnapshots(int $reservationId, array $orders): void
    {
        $reservation = DB::table('reservations')->where('reservation_id', $reservationId)->first();
        if (! $reservation) {
            throw new RuntimeException("Reservation {$reservationId} disappeared while consolidating laundry orders.");
        }        $existingSnapshots = $reservation->legacy_order_snapshots ? json_decode($reservation->legacy_order_snapshots, true, 512, JSON_THROW_ON_ERROR) : [];
        $newSnapshots = array_map(fn ($order): array => $this->snapshotOrder($order), $orders);
        $existingOrderIds = array_column($existingSnapshots, 'order_id');
        $snapshots = array_merge($existingSnapshots, array_values(array_filter($newSnapshots, static fn (array $snapshot): bool => ! in_array($snapshot['order_id'] ?? null, $existingOrderIds, true))));
        $latestCompletedOrder = collect($orders)->first(static fn ($order): bool => ($order->status ?? null) === 'completed');
        $columns = Schema::getColumnListing('reservations');
        $updates = ['legacy_order_snapshots' => json_encode($snapshots, JSON_THROW_ON_ERROR),            'updated_at' => now()];
        if ($reservation->total_price === null) {
            $updates['total_price'] = array_sum(array_map(static fn ($order): float => (float) ($order->total_amount ?? 0), $orders));
        }        if ($reservation->service_price === null) {
            $updates['service_price'] = array_sum(array_map(static fn ($order): float => (float) ($order->subtotal ?? 0), $orders));
        }        if ($reservation->weight_kg === null) {
            $updates['weight_kg'] = array_sum(array_map(static fn ($order): float => (float) ($order->weight_kg ?? 0), $orders));
        }        $updates['rush_charge'] = array_sum(array_map(static fn ($order): float => (float) ($order->rush_charge ?? 0), $orders));
        if ($reservation->service_id === null) {
            $updates['service_id'] = $orders[0]->service_id ?? null;
        }        if ($reservation->service_name_snapshot === null && Schema::hasTable('services')) {
            $serviceId = $orders[0]->service_id ?? null;
            if ($serviceId !== null) {
                $updates['service_name_snapshot'] = DB::table('services')->where('service_id', $serviceId)->value('service_name');
            }
        }        if ($latestCompletedOrder && $reservation->status !== 'completed') {
            $updates['status'] = 'completed';
        }        if ($latestCompletedOrder && $reservation->completed_at === null) {
            $updates['completed_at'] = $latestCompletedOrder->completed_at ?? $latestCompletedOrder->updated_at ?? $latestCompletedOrder->received_at ?? now();
        }        DB::table('reservations')->where('reservation_id', $reservationId)->update(array_intersect_key($updates, array_flip($columns)));
    }

    private function movePayments(array $orderReservationIds, string $paymentIdColumn, ?string $paymentOrderColumn): void
    {
        $paymentColumns = Schema::getColumnListing('payments');
        $legacyMethodColumn = in_array('method', $paymentColumns, true) ? 'method' : null;
        $payments = DB::table('payments')->get();
        foreach ($payments as $payment) {
            $updates = [];
            if ($paymentOrderColumn) {
                $orderId = (int) ($payment->{$paymentOrderColumn} ?? 0);
                if (! isset($orderReservationIds[$orderId])) {
                    throw new RuntimeException("Cannot preserve payment {$payment->{$paymentIdColumn}}: its laundry order is missing.");
                }                $updates['reservation_id'] = $orderReservationIds[$orderId];
            } elseif (empty($payment->reservation_id)) {
                throw new RuntimeException("Cannot preserve payment {$payment->{$paymentIdColumn}}: its reservation link is missing.");
            }            if (empty($payment->payment_reference)) {
                $updates['payment_reference'] = 'PAY-LEGACY-'.$payment->{$paymentIdColumn};
            }            if ($legacyMethodColumn && ! empty($payment->{$legacyMethodColumn})) {
                $updates['payment_method'] = $payment->{$legacyMethodColumn};
            }            if (empty($payment->paid_at) && ($payment->payment_status ?? 'paid') === 'paid') {
                $updates['paid_at'] = $payment->created_at ?? now();
            }            DB::table('payments')->where($paymentIdColumn, $payment->{$paymentIdColumn})->update($updates);
        }
    }

    private function addPaymentReservationForeignKey(): void
    {
        if (DB::table('payments')->whereNull('reservation_id')->exists()) {
            throw new RuntimeException('Cannot remove laundry orders while payments remain unlinked to reservations.');
        }        $hasReservationForeignKey = collect(Schema::getForeignKeys('payments'))->contains(static fn (array $foreignKey): bool => $foreignKey['foreign_table'] === 'reservations' && in_array('reservation_id', $foreignKey['columns'], true));
        if (! $hasReservationForeignKey) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->foreign('reservation_id', 'fk_payments_reservation')->references('reservation_id')->on('reservations')->restrictOnDelete();
            });
        }
    }

    private function moveNotificationLinks(array $orderReservationIds): void
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasColumn('notifications', 'order_id')) {
            return;
        }        if (! Schema::hasColumn('notifications', 'reservation_id')) {
            Schema::table('notifications', function (Blueprint $table): void {
                $table->unsignedBigInteger('reservation_id')->nullable();
            });
        }        foreach (DB::table('notifications')->whereNotNull('order_id')->get() as $notification) {
            $orderId = (int) $notification->order_id;
            $reservationId = $orderReservationIds[$orderId] ?? null;
            if ($reservationId === null) {
                throw new RuntimeException("Cannot preserve notification {$notification->notification_id}: its laundry order is missing.");
            }            if ($notification->reservation_id === null) {
                DB::table('notifications')->where('notification_id', $notification->notification_id)->update(['reservation_id' => $reservationId]);
            }
        }        $hasReservationForeignKey = collect(Schema::getForeignKeys('notifications'))->contains(static fn (array $foreignKey): bool => $foreignKey['foreign_table'] === 'reservations' && in_array('reservation_id', $foreignKey['columns'], true));
        if (! $hasReservationForeignKey) {
            Schema::table('notifications', function (Blueprint $table): void {
                $table->foreign('reservation_id', 'fk_notifications_reservation')->references('reservation_id')->on('reservations')->nullOnDelete();
            });
        }        $this->removeOrderReference('notifications', 'order_id');
    }

    private function removeOrderReference(string $tableName, string $orderColumn): void
    {
        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if (in_array($orderColumn, $foreignKey['columns'], true)) {
                Schema::table($tableName, function (Blueprint $table) use ($foreignKey): void {
                    $table->dropForeign($foreignKey['name']);
                });
            }
        }        foreach (Schema::getIndexes($tableName) as $index) {
            if (! ($index['primary'] ?? false) && in_array($orderColumn, $index['columns'], true)) {
                Schema::table($tableName, function (Blueprint $table) use ($index): void {
                    $table->dropIndex($index['name']);
                });
            }
        }        if (Schema::hasColumn($tableName, $orderColumn)) {
            Schema::table($tableName, function (Blueprint $table) use ($orderColumn): void {
                $table->dropColumn($orderColumn);
            });
        }
    }

    private function snapshotOrder(object $order): array
    {
        $snapshot = (array) $order;
        $orderId = $order->order_id ?? $order->id ?? null;
        foreach (['laundry_order_services', 'order_status_history'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'order_id') || $orderId === null) {
                continue;
            }            $snapshot[$tableName] = DB::table($tableName)->where('order_id', $orderId)->get()->map(static fn ($row): array => (array) $row)->all();
        }

        return $snapshot;
    }

    private function dropLegacyChildTables(): void
    {
        foreach (['laundry_order_services', 'order_status_history'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::drop($tableName);
            }
        }
    }

    private function assertNoRemainingOrderForeignKeys(): void
    {
        foreach (Schema::getTables() as $table) {
            $tableName = $table['name'];
            if ($tableName === 'laundry_orders') {
                continue;
            }            foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
                if ($foreignKey['foreign_table'] === 'laundry_orders') {
                    throw new RuntimeException("Cannot remove laundry_orders while {$tableName}.{$foreignKey['columns'][0]} still references it.");
                }
            }
        }
    }

    private function firstColumn(array $columns, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }

        return null;
    }
};
