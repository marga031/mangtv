<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'terms_accepted_at')) {
                    $table->dateTime('terms_accepted_at')->nullable();
                }

                if (! Schema::hasColumn('users', 'must_set_password')) {
                    $table->boolean('must_set_password')->default(false)->index();
                }
            });
        }

        if (! Schema::hasTable('staff_invitations')) {
            Schema::create('staff_invitations', function (Blueprint $table): void {
                $table->bigIncrements('invitation_id');
                $table->unsignedBigInteger('user_id');
                $table->string('token_hash', 64)->unique();
                $table->dateTime('expires_at');
                $table->dateTime('used_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
                $table->foreign('created_by')->references('user_id')->on('users')->nullOnDelete();
                $table->index(['user_id', 'used_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_invitations');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasColumn('users', 'terms_accepted_at')) {
                    $table->dropColumn('terms_accepted_at');
                }

                if (Schema::hasColumn('users', 'must_set_password')) {
                    $table->dropColumn('must_set_password');
                }
            });
        }
    }
};
