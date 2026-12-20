<?php

namespace App\Services\Push;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Log;

/** Default in local development: the push is written to the log instead of FCM. */
class LogPushGateway implements PushGateway
{
    public function send(DeviceToken $device, array $message): array
    {
        Log::info('[push] would send', [
            'token' => substr($device->token, 0, 12).'…',
            'title' => $message['title'],
            'body' => $message['body'],
            'data' => $message['data'],
        ]);

        return ['ok' => true, 'error' => null, 'unregistered' => false];
    }
}
