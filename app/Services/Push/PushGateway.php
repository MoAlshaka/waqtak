<?php

namespace App\Services\Push;

use App\Models\DeviceToken;

interface PushGateway
{
    /**
     * @param  array{title:string,body:string,data:array<string,string>}  $message
     * @return array{ok:bool,error:?string,unregistered:bool}
     */
    public function send(DeviceToken $device, array $message): array;
}
