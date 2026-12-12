<?php

namespace App\Contracts;

use App\Dto\NotificationDto;

interface NotificationChannelInterface
{

    public function send(NotificationDto $notification): void;
}
