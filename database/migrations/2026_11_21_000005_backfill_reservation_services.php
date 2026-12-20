<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('reservations')->whereNull('service_id')->whereNotNull('notes')->cursor() as $reservation) {
            if (preg_match('/(?:^|\R)Service:\s*([^\r\n]+)/i', (string) $reservation->notes, $matches) !== 1) {
                continue;
            }            $service = DB::table('services')->where('service_name', trim($matches[1]))->first(['service_id', 'service_name']);
            if (! $service) {
                continue;
            }            DB::table('reservations')->where('reservation_id', $reservation->reservation_id)->update(['service_id' => $service->service_id,                'service_name_snapshot' => $service->service_name]);
        }
    }

    public function down(): void {}
};
