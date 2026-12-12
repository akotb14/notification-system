<?php

namespace App\Services\Notification\Sms;

use App\Contracts\SmsProviderInterface;
use App\Dto\NotificationDto;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TextkitSmsProvider implements SmsProviderInterface
{
    public function send(NotificationDto $notificationDto): void
    {
        $result = Http::withToken(config('services.textkit.key'))
            ->post(config('services.textkit.endpoint'), [
                'to' => $notificationDto->recipient,
                'from' => config('services.textkit.from'),
                'body' => $notificationDto->content,
            ])->json() ?? [];

        if (($result['error'] ?? null) !== null) {
            throw new RuntimeException(
                'TextKit rejected the SMS: ' . ($result['error']['message'] ?? 'unknown error')
            );
        }
    }
}
