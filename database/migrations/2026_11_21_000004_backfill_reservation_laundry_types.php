<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('reservations')->whereNull('laundry_type')->whereNotNull('notes')->cursor() as $reservation) {
            if (preg_match('/(?:^|\R)Laundry type:\s*([^\r\n]+)/i', (string) $reservation->notes, $matches) === 1) {
                DB::table('reservations')->where('reservation_id', $reservation->reservation_id)->update(['laundry_type' => trim($matches[1])]);
            }
        }
    }

    public function down(): void {}
};
