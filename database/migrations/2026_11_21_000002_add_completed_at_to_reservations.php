<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reservations', 'completed_at')) {
            Schema::table('reservations', function (Blueprint $table): void {
                $table->dateTime('completed_at')->nullable();
            });
        }        DB::table('reservations')->where('status', 'completed')->whereNull('completed_at')->whereNotNull('updated_at')->update(['completed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('reservations', 'completed_at')) {
            Schema::table('reservations', function (Blueprint $table): void {
                $table->dropColumn('completed_at');
            });
        }
    }
};
