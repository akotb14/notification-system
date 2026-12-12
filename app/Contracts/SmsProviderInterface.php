<?php

namespace App\Contracts;

use App\Dto\NotificationDto;

interface SmsProviderInterface
{
    public function send(NotificationDto $notification): void;
}
