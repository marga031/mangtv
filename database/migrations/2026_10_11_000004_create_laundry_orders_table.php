<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('laundry_orders')) {
            return;
        }        Schema::create('laundry_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->nullable()->constrained('reservations')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('laundry_services')->restrictOnDelete();
            $table->string('reference_number')->unique();
            $table->decimal('weight_kg', 8, 2);
            $table->decimal('rush_charge', 10, 2)->default(0);
            $table->decimal('special_charge', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->string('payment_status')->default('unpaid')->index();
            $table->string('status')->default('received')->index();
            $table->dateTime('estimated_pickup_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laundry_orders');
    }
};
