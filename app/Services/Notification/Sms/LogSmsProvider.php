<?php

namespace App\Services\Notification\Sms;

use App\Contracts\SmsProviderInterface;
use App\Dto\NotificationDto;
use Illuminate\Support\Facades\Log;

/**
 * Writes the message to the Laravel log instead of sending it. This is the
 * default so local development and the test suite never touch a real network
 * or spend the provider's free quota.
 */
class LogSmsProvider implements SmsProviderInterface
{
    public function send(NotificationDto $notification): void
    {
        Log::info('SMS sent', [
            'to' => $notification->recipient,
            'message' => $notification->content,
        ]);
    }
}
