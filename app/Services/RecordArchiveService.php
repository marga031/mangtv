<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RecordArchiveService
{
    private const SOURCES = [
        'expenses' => ['id', 'expense_id'],
        'reservation_slots' => 'slot_id',
    ];

    public function archive(string $table, string $keyColumn, int|string $key, ?int $userId): void
    {
        $this->validateSource($table, $keyColumn);
        $record = DB::table($table)->where($keyColumn, $key)->lockForUpdate()->first();
        abort_unless($record, 404);

        DB::table('record_archives')->insert([
            'source_table' => $table,
            'source_key_column' => $keyColumn,
            'source_key' => (string) $key,
            'record_data' => json_encode((array) $record, JSON_THROW_ON_ERROR),
            'archived_by' => $userId,
            'archived_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);
        DB::table($table)->where($keyColumn, $key)->delete();
    }

    public function restore(int $archiveId): void
    {
        DB::transaction(function () use ($archiveId): void {
            $archive = DB::table('record_archives')->where('archive_id', $archiveId)->lockForUpdate()->first();
            abort_unless($archive, 404);
            if (Carbon::parse($archive->expires_at)->lte(now())) {
                throw ValidationException::withMessages(['archive' => 'This archive has expired and can no longer be restored.']);
            }

            $table = (string) $archive->source_table;
            $keyColumn = (string) $archive->source_key_column;
            $this->validateSource($table, $keyColumn);
            $record = json_decode($archive->record_data, true, 512, JSON_THROW_ON_ERROR);
            if (DB::table($table)->where($keyColumn, $archive->source_key)->exists()) {
                throw ValidationException::withMessages(['archive' => 'A record with this ID already exists. The archived copy was kept.']);
            }
            DB::table($table)->insert($record);
            DB::table('record_archives')->where('archive_id', $archiveId)->delete();
        });
    }

    public function purgeExpired(): int
    {
        return DB::table('record_archives')->where('expires_at', '<=', now())->delete();
    }

    private function validateSource(string $table, string $keyColumn): void
    {
        $allowed = self::SOURCES[$table] ?? null;
        abort_unless($allowed !== null && in_array($keyColumn, (array) $allowed, true) && Schema::hasTable($table), 404);
    }
}
