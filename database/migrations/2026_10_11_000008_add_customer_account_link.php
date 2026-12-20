<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            throw new RuntimeException('Import laundry_management.sql before migrating customer accounts.');
        }        if (! Schema::hasColumn('users', 'customer_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unsignedBigInteger('customer_id')->nullable()->index();
            });
        }        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(20) NOT NULL DEFAULT 'staff'");
        }        $hasForeignKey = collect(Schema::getForeignKeys('users'))->contains(fn (array $key): bool => in_array('customer_id', $key['columns'], true));
        if (! $hasForeignKey) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreign('customer_id')->references('customer_id')->on('customers')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'customer_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropForeign(['customer_id']);
                $table->dropColumn('customer_id');
            });
        }
    }
};
