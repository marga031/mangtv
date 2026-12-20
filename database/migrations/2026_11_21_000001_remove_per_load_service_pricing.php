<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [];
        foreach (['per_load_price', 'load_weight_kg'] as $column) {
            if (Schema::hasColumn('services', $column)) {
                $columns[] = $column;
            }
        }        if ($columns !== []) {
            Schema::table('services', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        $hasPerLoadPrice = Schema::hasColumn('services', 'per_load_price');
        $hasLoadWeight = Schema::hasColumn('services', 'load_weight_kg');
        if (! $hasPerLoadPrice || ! $hasLoadWeight) {
            Schema::table('services', function (Blueprint $table) use ($hasPerLoadPrice, $hasLoadWeight): void {
                if (! $hasPerLoadPrice) {
                    $table->decimal('per_load_price', 10, 2)->nullable();
                }                if (! $hasLoadWeight) {
                    $table->decimal('load_weight_kg', 8, 2)->nullable();
                }
            });
        }
    }
};
