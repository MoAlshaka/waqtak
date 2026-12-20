<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class DispatchReminders extends Command
{
    protected $signature = 'reminders:dispatch {--limit=200}';

    protected $description = 'Queue every reminder whose fire time has arrived';

    public function handle(ReminderService $reminders): int
    {
        $report = $reminders->dispatchDue(limit: (int) $this->option('limit'));

        $this->info(sprintf(
            'Due: %d · queued: %d · stale: %d',
            $report['due'],
            $report['queued'],
            $report['stale'],
        ));

        return self::SUCCESS;
    }
}
