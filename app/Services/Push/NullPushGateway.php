<?php

namespace App\Services\Push;

use App\Models\DeviceToken;

class NullPushGateway implements PushGateway
{
    public function send(DeviceToken $device, array $message): array
    {
        return ['ok' => true, 'error' => null, 'unregistered' => false];
    }
}
