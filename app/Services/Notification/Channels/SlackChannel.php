<?php

namespace App\Services\Notification\Channels;

use App\Contracts\NotificationChannelInterface;
use App\Dto\NotificationDto;
use App\Services\Notification\Slack\SlackWebhookProvider;

class SlackChannel implements NotificationChannelInterface
{
    public function __construct(private SlackWebhookProvider $provider) {}
    public function send(NotificationDto $notification) :void{
        $this->provider->send($notification);
    }
}
