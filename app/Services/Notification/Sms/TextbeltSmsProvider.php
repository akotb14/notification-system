<?php

namespace App\Services\Notification\Sms;

use App\Contracts\SmsProviderInterface;
use App\Dto\NotificationDto;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Free SMS via https://textbelt.com. The default key "textbelt" allows one
 * message per day; a paid key raises the quota. Both rejections (out of quota,
 * bad key) arrive as {"success": false, "error": "..."}.
 */
class TextbeltSmsProvider implements SmsProviderInterface
{
    private const ENDPOINT = 'https://textbelt.com/text';

    public function send(NotificationDto $notification): void
    {
        $result = Http::asForm()
            ->timeout(10)
            ->post(self::ENDPOINT, [
                'phone' => $notification->recipient,
                'message' => $notification->content,
                'key' => config('services.textbelt.key'),
            ])
            ->json() ?? [];

        // Textbelt signals failure with success=false and a *plain string* error
        // ({"success": false, "error": "Out of quota"}), unlike Textkit, whose
        // error is a nested object with a "message" key.
        if (! ($result['success'] ?? false)) {
            throw new RuntimeException(
                'Textbelt rejected the SMS: '.($result['error'] ?? 'unknown error')
            );
        }
    }
}
