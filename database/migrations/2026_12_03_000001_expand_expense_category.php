<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expenses') || ! Schema::hasColumn('expenses', 'category')) {
            return;
        }

        Schema::table('expenses', function (Blueprint $table): void {
            $table->string('category', 100)->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('expenses') || ! Schema::hasColumn('expenses', 'category')) {
            return;
        }

        // Keep category values intact when rolling back this migration.
        Schema::table('expenses', function (Blueprint $table): void {
            $table->string('category', 255)->change();
        });
    }
};
