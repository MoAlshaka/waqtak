<?php

namespace App\Observers;

use App\Models\TimeBlock;
use App\Services\ReminderService;

class TimeBlockObserver
{
    public function __construct(private ReminderService $reminders) {}

    public function saved(TimeBlock $block): void
    {
        $this->reminders->syncBlock($block);
    }

    public function deleted(TimeBlock $block): void
    {
        $this->reminders->cancelPending($block);
    }
}
