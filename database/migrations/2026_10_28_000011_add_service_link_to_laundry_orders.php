<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('laundry_orders', 'service_id')) {
            return;
        }        Schema::table('laundry_orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('service_id')->nullable()->after('customer_id')->index();
            $table->foreign('service_id')->references('service_id')->on('services')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('laundry_orders', 'service_id')) {
            return;
        }        Schema::table('laundry_orders', function (Blueprint $table): void {
            $table->dropForeign(['service_id']);
            $table->dropColumn('service_id');
        });
    }
};
