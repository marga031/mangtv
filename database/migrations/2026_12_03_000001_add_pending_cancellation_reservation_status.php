<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE reservations MODIFY status ENUM('pending','confirmed','pending_cancellation','cancelled','late','completed','no_show') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        DB::table('reservations')->where('status', 'pending_cancellation')->update(['status' => 'cancelled']);
        DB::statement("ALTER TABLE reservations MODIFY status ENUM('pending','confirmed','cancelled','late','completed','no_show') NOT NULL DEFAULT 'pending'");
    }
};
