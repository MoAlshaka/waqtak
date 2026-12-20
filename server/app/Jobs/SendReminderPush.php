<?php

namespace App\Jobs;

use App\Models\Reminder;
use App\Services\Push\PushGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendReminderPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public int $reminderId) {}

    public function handle(PushGateway $gateway): void
    {
        $reminder = Reminder::with('user.deviceTokens')->find($this->reminderId);

        if (! $reminder || $reminder->status !== Reminder::STATUS_PENDING) {
            return;
        }

        $user = $reminder->user;

        if (! $user || ! $user->isActive()) {
            $reminder->forceFill([
                'status' => Reminder::STATUS_CANCELLED,
                'error' => 'user_inactive',
            ])->save();

            return;
        }

        $devices = $user->deviceTokens;

        if ($devices->isEmpty()) {
            $reminder->forceFill([
                'status' => Reminder::STATUS_FAILED,
                'attempts' => $reminder->attempts + 1,
                'error' => 'no_device_tokens',
            ])->save();

            return;
        }

        $message = [
            'title' => $reminder->title,
            'body' => (string) $reminder->body,
            'data' => array_merge(
                array_map(
                    fn ($value) => is_scalar($value) || $value === null ? (string) $value : (string) json_encode($value),
                    $reminder->payload ?? []
                ),
                ['reminder_id' => (string) $reminder->id, 'type' => $reminder->type],
            ),
        ];

        $sent = 0;
        $lastError = null;

        foreach ($devices as $device) {
            $result = $gateway->send($device, $message);

            if ($result['ok']) {
                $sent++;

                continue;
            }

            $lastError = $result['error'];

            if ($result['unregistered']) {
                $device->delete();
            }
        }

        if ($sent > 0) {
            $reminder->forceFill([
                'status' => Reminder::STATUS_SENT,
                'sent_at' => now(),
                'attempts' => $reminder->attempts + 1,
                'error' => null,
            ])->save();

            return;
        }

        Log::warning('[push] reminder not delivered', ['reminder_id' => $reminder->id, 'error' => $lastError]);

        $reminder->forceFill([
            'status' => $reminder->attempts + 1 >= $this->tries ? Reminder::STATUS_FAILED : Reminder::STATUS_PENDING,
            'attempts' => $reminder->attempts + 1,
            'error' => $lastError ?? 'delivery_failed',
        ])->save();
    }
}
