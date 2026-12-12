<?php

namespace App\Services\Notification;

use App\Contracts\NotificationChannelInterface;
use App\Dto\NotificationDto;

class NotificationDispatcher
{
    public function __construct(private NotificationResolver $resolver) {}

    public function send(string $channel, NotificationDto $notification): void
    {
        $channel = $this->resolver->resolve(
            'channels',
            $channel,
            NotificationChannelInterface::class
        );

        $channel->send($notification);
    }
}
