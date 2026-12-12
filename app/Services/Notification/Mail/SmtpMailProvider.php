<?php

namespace App\Services\Notification\Mail;

use App\Contracts\MailProviderInterface;
use App\Dto\NotificationDto;
use Illuminate\Support\Facades\Mail;

class SmtpMailProvider implements MailProviderInterface
{
    public function send(NotificationDto $notification): void
    {
        Mail::mailer('smtp')->raw($notification->content, function ($message) use ($notification) {
            $message->from(config('mail.from.address'), config('mail.from.name'))
                ->to($notification->recipient);

            if ($notification->subject !== null) {
                $message->subject($notification->subject);
            }
        });
    }
}
