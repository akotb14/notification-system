<?php

namespace App\Services\Notification\Slack;

use App\Dto\NotificationDto;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SlackWebhookProvider
{
    public function send(NotificationDto $notification): void
    {
        $response = Http::timeout(10)->post(config('services.slack.url'), [
            'text' => $notification->content,
        ]);

        // Slack answers "ok" as plain text on success, so a missing JSON body is
        // normal. A failed status or an error body both mean nothing was posted.
        $result = $response->json() ?? [];

        if ($response->failed() || ($result['error'] ?? null) !== null) {
            throw new RuntimeException(
                'Slack rejected the notification: '.($result['error']['message'] ?? 'unknown error')
            );
        }
    }
}
