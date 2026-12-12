<?php

namespace App\Services\Notification\Channels;

use App\Contracts\MailProviderInterface;
use App\Contracts\NotificationChannelInterface;
use App\Dto\NotificationDto;
use App\Services\Notification\NotificationResolver;

class MailChannel implements NotificationChannelInterface
{
    public function __construct(private NotificationResolver $resolver) {}

    public function send(NotificationDto $notification): void
    {
        $provider = $this->resolver->resolve(
            'mail.providers',
            $notification->provider ?? config('notifications.mail.default'),
            MailProviderInterface::class
        );

        $provider->send($notification);
    }
}
