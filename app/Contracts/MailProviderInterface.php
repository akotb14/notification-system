<?php

namespace App\Contracts;

use App\Dto\NotificationDto;

interface MailProviderInterface
{
    public function send(NotificationDto $notification): void;
}
