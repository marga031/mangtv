<?php

namespace App\Console\Commands;

use App\Services\RecordArchiveService;
use Illuminate\Console\Command;

class PurgeExpiredArchives extends Command
{
    protected $signature = 'archives:purge-expired';

    protected $description = 'Permanently remove archived records after their 30-day recovery period';

    public function handle(RecordArchiveService $archives): int
    {
        $count = $archives->purgeExpired();
        $this->info("Permanently removed {$count} expired archive(s).");

        return self::SUCCESS;
    }
}
