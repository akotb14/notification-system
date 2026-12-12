<?php

namespace App\Services\Notification\Mail;

use App\Contracts\MailProviderInterface;
use App\Dto\NotificationDto;
use Illuminate\Support\Facades\Mail;

class MailgunMailProvider implements MailProviderInterface
{
    public function send(NotificationDto $notification): void
    {
        Mail::mailer('mailgun')->raw($notification->content, function ($message) use ($notification) {
            $message->from(config('mail.from.address'), config('mail.from.name'))
                ->to($notification->recipient);

            // The contract allows a missing subject; only set one when we have it.
            if ($notification->subject !== null) {
                $message->subject($notification->subject);
            }
        });
    }
}
