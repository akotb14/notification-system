<?php

use App\Contracts\NotificationChannelInterface;
use App\Dto\NotificationDto;
use App\Services\Notification\Mail\MailgunMailProvider;
use App\Services\Notification\NotificationDispatcher;
use Illuminate\Support\Facades\Mail;

/*
|--------------------------------------------------------------------------
| The proof: a third channel, added from the outside
|--------------------------------------------------------------------------
|
| Everything this channel needs is defined here, in the test. No file under
| app/ is touched: not NotificationDispatcher, not MailChannel, not the
| interfaces. Only a config key and a container binding are added at runtime.
|
*/

it('runs a brand new channel without modifying any existing class', function () {
    $push = new class implements NotificationChannelInterface
    {
        /** @var array<int, NotificationDto> */
        public array $sent = [];

        public function send(NotificationDto $notification): void
        {
            $this->sent[] = $notification;
        }
    };

    config(['notifications.channels.push' => $push::class]);
    app()->instance($push::class, $push);

    app(NotificationDispatcher::class)->send(
        'push',
        new NotificationDto(recipient: 'device-token-123', content: 'Your order shipped'),
    );

    expect($push->sent)
        ->toHaveCount(1)
        ->and($push->sent[0]->content)->toBe('Your order shipped');
});

it('reports an unknown channel with the config key that is missing', function () {
    expect(fn () => app(NotificationDispatcher::class)->send(
        'carrier-pigeon',
        new NotificationDto(recipient: 'x', content: 'y'),
    ))->toThrow(
        InvalidArgumentException::class,
        'Nothing is configured at [notifications.channels.carrier-pigeon]'
    );
});

/*
| The name came from the request body, so the caller gets a client error. This
| used to fall through to a 500 because InvalidArgumentException is not an HTTP
| exception.
*/
it('answers 422 for an unknown channel instead of a server error', function () {
    $this->postJson('/api/notifications', [
        'channel' => 'carrier-pigeon',
        'body' => 'Hello',
    ])
        ->assertStatus(422)
        ->assertJson([
            'status' => 'error',
            'message' => 'Nothing is configured at [notifications.channels.carrier-pigeon].',
        ]);
});

it('answers 422 when the channel exists but the provider does not', function () {
    $this->postJson('/api/notifications', [
        'channel' => 'sms',
        'to' => '5555555555',
        'body' => 'Hello',
        'provider' => 'no-such-vendor',
    ])->assertStatus(422)->assertJson(['status' => 'error']);
});

/*
| The contract makes "subject" optional. This test fails with a TypeError if the
| mailgun provider assumes it is always there.
*/
it('sends mail when the notification has no subject', function () {
    config(['mail.mailers.mailgun.transport' => 'array']);

    app(MailgunMailProvider::class)->send(
        new NotificationDto(recipient: 'customer@example.com', content: 'Your order shipped'),
    );

    expect(Mail::mailer('mailgun')->getSymfonyTransport()->messages())->toHaveCount(1);
});

it('accepts a notification over http without any channel number', function () {
    config(['mail.mailers.mailgun.transport' => 'array']);

    $this->postJson('/api/notifications', [
        'channel' => 'mail',
        'to' => 'customer@example.com',
        'subject' => 'Order shipped',
        'body' => 'Your order is on the way.',
    ])->assertOk()->assertJson(['status' => 'success']);

    expect(Mail::mailer('mailgun')->getSymfonyTransport()->messages())->toHaveCount(1);
});
