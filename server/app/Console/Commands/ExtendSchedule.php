<?php

namespace App\Console\Commands;

use App\Services\RecurrenceService;
use Illuminate\Console\Command;

class ExtendSchedule extends Command
{
    protected $signature = 'schedule:extend';

    protected $description = 'Top up recurring blocks and tasks so the rolling horizon stays full';

    public function handle(RecurrenceService $recurrence): int
    {
        $report = $recurrence->extendAll();

        $this->info("Extended: {$report['blocks']} blocks, {$report['tasks']} tasks");

        return self::SUCCESS;
    }
}
