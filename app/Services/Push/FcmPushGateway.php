<?php

namespace App\Services\Push;

use App\Models\DeviceToken;

class FcmPushGateway implements PushGateway
{
    public function __construct(private FcmClient $client) {}

    public function send(DeviceToken $device, array $message): array
    {
        $data = array_map('strval', $message['data'] ?? []);

        $payload = [
            'notification' => [
                'title' => $message['title'],
                'body' => $message['body'],
            ],
            'data' => $data,
            'android' => [
                'priority' => 'HIGH',
                'notification' => [
                    'channel_id' => 'waqtak_reminders',
                    'sound' => 'default',
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ],
            ],
        ];

        return $this->client->send($device->token, $payload);
    }
}
