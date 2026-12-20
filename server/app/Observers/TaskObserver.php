<?php

namespace App\Observers;

use App\Models\Task;
use App\Services\ReminderService;

class TaskObserver
{
    public function __construct(private ReminderService $reminders) {}

    public function saved(Task $task): void
    {
        $this->reminders->syncTask($task);
    }

    public function deleted(Task $task): void
    {
        $this->reminders->cancelPending($task);
    }
}
