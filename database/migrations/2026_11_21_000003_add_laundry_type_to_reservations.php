<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reservations', 'laundry_type')) {
            Schema::table('reservations', function (Blueprint $table): void {
                $table->string('laundry_type', 64)->nullable()->after('service_name_snapshot');
            });
        }        foreach (DB::table('reservations')->whereNull('laundry_type')->whereNotNull('notes')->cursor() as $reservation) {
            if (preg_match('/^Laundry type:\s*(.+)$/i', trim((string) $reservation->notes), $matches) === 1) {
                DB::table('reservations')->where('reservation_id', $reservation->reservation_id)->update(['laundry_type' => trim($matches[1])]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('reservations', 'laundry_type')) {
            Schema::table('reservations', function (Blueprint $table): void {
                $table->dropColumn('laundry_type');
            });
        }
    }
};
