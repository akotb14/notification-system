<?php

namespace App\Http\Controllers;

use App\Dto\NotificationDto;
use App\Http\Requests\SendNotificationRequest;
use App\Services\Notification\NotificationDispatcher;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function __construct(private NotificationDispatcher $dispatcher) {}

    public function store(SendNotificationRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->dispatcher->send(
            $data['channel'],
            new NotificationDto(
                content: $data['body'],
                recipient: $data['to'] ?? null,
                provider: $data['provider'] ?? null,
                subject: $data['subject'] ?? null,
            ),
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Notification sent.',
        ]);
    }
}
