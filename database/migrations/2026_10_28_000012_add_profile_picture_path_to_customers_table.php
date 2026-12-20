<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers') || Schema::hasColumn('customers', 'profile_picture_path')) {
            return;
        }        Schema::table('customers', function (Blueprint $table): void {
            $table->string('profile_picture_path')->nullable()->after('address');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('customers') || ! Schema::hasColumn('customers', 'profile_picture_path')) {
            return;
        }        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn('profile_picture_path');
        });
    }
};
