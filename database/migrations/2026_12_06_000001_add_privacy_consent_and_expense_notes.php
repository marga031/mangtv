<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'privacy_consent_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->dateTime('privacy_consent_at')->nullable());
        }
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'account_deleted_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->dateTime('account_deleted_at')->nullable());
        }
        if (Schema::hasTable('expenses') && ! Schema::hasColumn('expenses', 'notes')) {
            Schema::table('expenses', fn (Blueprint $table) => $table->text('notes')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'notes')) {
            Schema::table('expenses', fn (Blueprint $table) => $table->dropColumn('notes'));
        }
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'privacy_consent_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('privacy_consent_at'));
        }
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'account_deleted_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('account_deleted_at'));
        }
    }
};
