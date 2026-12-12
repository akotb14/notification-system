<?php

use App\Services\Notification\Channels\MailChannel;
use App\Services\Notification\Channels\SlackChannel;
use App\Services\Notification\Channels\SmsChannel;
use App\Services\Notification\Mail\MailgunMailProvider;
use App\Services\Notification\Mail\SmtpMailProvider;
use App\Services\Notification\Sms\LogSmsProvider;
use App\Services\Notification\Sms\TextbeltSmsProvider;
use App\Services\Notification\Sms\TextkitSmsProvider;

return [
    'mail' => [
        // The provider used when a notification does not name one.
        'default' => env('NOTIFICATION_MAIL_PROVIDER', 'mailgun'),

        'providers' => [
            'mailgun' => MailgunMailProvider::class,
            'smtp' => SmtpMailProvider::class,
        ],
    ],

    'sms' => [
        // "log" writes to the log so local work costs nothing. Set
        // NOTIFICATION_SMS_PROVIDER=textbelt to send a real SMS.
        'default' => env('NOTIFICATION_SMS_PROVIDER', 'log'),

        'providers' => [
            'log' => LogSmsProvider::class,
            'textbelt' => TextbeltSmsProvider::class,
            'textkit' => TextkitSmsProvider::class,
        ],
    ],
   
    'channels' => [
        'mail' => MailChannel::class,
        'sms' => SmsChannel::class,
        'slack' => SlackChannel::class,
    ],
];
