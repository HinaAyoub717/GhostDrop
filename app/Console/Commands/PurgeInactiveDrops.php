<?php

namespace App\Console\Commands;

use App\Services\DropService;
use Illuminate\Console\Command;

class PurgeInactiveDrops extends Command
{
    protected $signature = 'ghostdrop:purge';

    protected $description = 'Delete stored files for expired or fully downloaded drops';

    public function handle(DropService $drops): int
    {
        $purged = $drops->purgeInactive();

        $this->info("Purged files for {$purged} inactive drop(s).");

        return self::SUCCESS;
    }
}
