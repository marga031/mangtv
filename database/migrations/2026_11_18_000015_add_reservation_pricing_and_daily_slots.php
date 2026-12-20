<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->string('service_type', 32)->default('other');
            $table->decimal('price_8_to_8_5', 10, 2)->nullable();
            $table->decimal('per_load_price', 10, 2)->nullable();
            $table->decimal('load_weight_kg', 8, 2)->nullable();
        });
        Schema::table('reservations', function (Blueprint $table): void {
            $table->date('slot_date')->nullable();
            $table->unsignedTinyInteger('slot_number')->nullable();
            $table->unsignedBigInteger('service_id')->nullable()->index();
            $table->string('service_name_snapshot', 120)->nullable();
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->decimal('service_price', 10, 2)->nullable();
            $table->decimal('rush_charge', 10, 2)->default(0);
            $table->decimal('total_price', 10, 2)->nullable();
        });
        Schema::create('reservation_days', function (Blueprint $table): void {
            $table->date('reservation_date')->primary();
            $table->timestamp('created_at')->useCurrent();
        });
        $dailyNumbers = [];
        foreach (DB::table('reservations')->orderBy('reservation_date')->orderBy('reservation_id')->get() as $reservation) {
            $day = DB::table('reservation_slots')->where('slot_id', $reservation->slot_id)->value('slot_date') ?? substr((string) $reservation->reservation_date, 0, 10);
            $number = null;
            if (in_array($reservation->status, ['pending', 'confirmed'], true)) {
                $dailyNumbers[$day] = ($dailyNumbers[$day] ?? 0) + 1;
                $number = $dailyNumbers[$day];
                DB::table('reservation_days')->insertOrIgnore(['reservation_date' => $day]);
            }            DB::table('reservations')->where('reservation_id', $reservation->reservation_id)->update(['slot_date' => $day,                'slot_number' => $number]);
        }        Schema::table('reservations', function (Blueprint $table): void {
            $table->unique(['slot_date', 'slot_number'], 'uq_reservation_daily_number');
        });
        $services = DB::table('services')->get();
        foreach ($services as $service) {
            $name = mb_strtolower($service->service_name);
            $type = str_contains($name, 'wash and fold') || str_contains($name, 'full service') ? 'full_service' : (str_contains($name, 'self') ? 'self_service' : (str_contains($name, 'linen') ? 'linen' : (str_contains($name, 'comforter') ? 'comforter' : (str_contains($name, 'rush') ? 'rush' : 'other'))));
            $updates = ['service_type' => $type];
            if ($type === 'full_service') {
                if ((float) $service->price <= 0) {
                    $updates['price'] = 200;
                }                $updates['price_8_to_8_5'] = 250;
                $updates['pricing_method'] = 'fixed';
            }            if ($type === 'self_service' && (float) $service->price <= 0) {
                $updates['price'] = 80;
                $updates['pricing_method'] = 'fixed';
            }            DB::table('services')->where('service_id', $service->service_id)->update($updates);
        }        foreach ([['Self Service', 'self_service', 80, 'Self-service wash; detergent and fabric conditioner are not included.'],            ['Linen', 'linen', 0, 'Separate pricing; configure the price in Services & Pricing before accepting bookings.'],            ['Comforter', 'comforter', 0, 'Separate pricing; configure the price in Services & Pricing before accepting bookings.'],            ['Full Service (Wash, Dry, Fold)', 'full_service', 200, 'Full service includes washing, drying, and folding.'],            ['Rush Service', 'rush', 0, 'Additional rush charge; configure the amount in Services & Pricing.']] as [$name, $type, $price, $description]) {
            if (! DB::table('services')->where('service_type', $type)->exists()) {
                DB::table('services')->insert(['service_name' => $name,                    'description' => $description,                    'pricing_method' => $type === 'full_service' ? 'fixed' : 'fixed',                    'price' => $price,                    'is_special_service' => in_array($type, ['rush', 'linen', 'comforter'], true),                    'status' => 'active',                    'service_type' => $type,                    'price_8_to_8_5' => $type === 'full_service' ? 250 : null,                    'created_at' => now(),                    'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_days');
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropUnique('uq_reservation_daily_number');
            $table->dropIndex(['service_id']);
            $table->dropColumn(['slot_date', 'slot_number', 'service_id', 'service_name_snapshot', 'weight_kg', 'service_price', 'rush_charge', 'total_price']);
        });
        Schema::table('services', function (Blueprint $table): void {
            $table->dropColumn(['service_type', 'price_8_to_8_5', 'per_load_price', 'load_weight_kg']);
        });
    }
};
