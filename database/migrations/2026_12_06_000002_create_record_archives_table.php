<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('record_archives', function (Blueprint $table): void {
            $table->bigIncrements('archive_id');
            $table->string('source_table', 64);
            $table->string('source_key_column', 64);
            $table->string('source_key', 128);
            $table->json('record_data');
            $table->unsignedBigInteger('archived_by')->nullable();
            $table->timestamp('archived_at')->useCurrent();
            $table->dateTime('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('record_archives');
    }
};
