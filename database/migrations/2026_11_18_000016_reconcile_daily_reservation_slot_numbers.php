<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('reservations')->update(['slot_number' => null]);
        $nextByDate = [];
        foreach (DB::table('reservations')->whereIn('status', ['pending', 'confirmed'])->orderBy('slot_date')->orderBy('reservation_id')->get(['reservation_id', 'slot_date']) as $reservation) {
            if (! $reservation->slot_date) {
                continue;
            }            $nextByDate[$reservation->slot_date] = ($nextByDate[$reservation->slot_date] ?? 0) + 1;
            if ($nextByDate[$reservation->slot_date] <= 20) {
                DB::table('reservations')->where('reservation_id', $reservation->reservation_id)->update(['slot_number' => $nextByDate[$reservation->slot_date]]);
            }            DB::table('reservation_days')->insertOrIgnore(['reservation_date' => $reservation->slot_date]);
        }
    }

    public function down(): void {}
};
