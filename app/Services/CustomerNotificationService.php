<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerNotificationService
{
    public function statusChanged(int $customerId, int $reservationId, string $oldStatus, string $newStatus): void
    {
        if ($oldStatus === $newStatus || ! Schema::hasTable('notifications')) {
            return;
        }

        $type = $newStatus === 'cancelled' ? 'cancellation' : 'status_update';
        $message = sprintf(
            'Reservation %s status changed from %s to %s.',
            DB::table('reservations')->where('reservation_id', $reservationId)->value('reservation_code') ?: '#'.$reservationId,
            str_replace('_', ' ', $oldStatus),
            str_replace('_', ' ', $newStatus)
        );

        $duplicate = DB::table('notifications')
            ->where('customer_id', $customerId)
            ->where('reservation_id', $reservationId)
            ->where('notification_type', $type)
            ->where('message', $message)
            ->exists();

        if ($duplicate) {
            return;
        }

        $customerEmail = DB::table('customers')->where('customer_id', $customerId)->value('email');
        $values = [
            'customer_id' => $customerId,
            'reservation_id' => $reservationId,
            'notification_type' => $type,
            'recipient_email' => $customerEmail,
            'subject' => $newStatus === 'cancelled' ? 'Reservation cancelled' : 'Laundry reservation update',
            'message' => $message,
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
        ];

        if (Schema::hasColumn('notifications', 'read_at')) {
            $values['read_at'] = null;
        }

        DB::table('notifications')->insert($values);
    }
}
