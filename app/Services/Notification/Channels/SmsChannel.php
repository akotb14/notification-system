<?php

namespace App\Services\Notification\Channels;

use App\Contracts\NotificationChannelInterface;
use App\Contracts\SmsProviderInterface;
use App\Dto\NotificationDto;
use App\Services\Notification\NotificationResolver;

class SmsChannel implements NotificationChannelInterface
{
    public function __construct(private NotificationResolver $resolver) {}

    public function send(NotificationDto $notification): void
    {
        $provider = $this->resolver->resolve(
            'sms.providers',
            $notification->provider ?? config('notifications.sms.default'),
            SmsProviderInterface::class
        );

        $provider->send($notification);
    }
}
