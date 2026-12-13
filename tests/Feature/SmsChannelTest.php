<?php

use App\Contracts\SmsProviderInterface;
use App\Dto\NotificationDto;
use App\Services\Notification\NotificationDispatcher;
use App\Services\Notification\Sms\TextbeltSmsProvider;
use App\Services\Notification\Sms\TextkitSmsProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

it('posts to textbelt with the configured key', function () {
    config(['services.textbelt.key' => 'textbelt']);
    Http::fake([
        'textbelt.com/*' => Http::response(['success' => true, 'quotaRemaining' => 1, 'textId' => 42]),
    ]);

    app(TextbeltSmsProvider::class)->send(
        new NotificationDto(recipient: '5555555555', content: 'Hello world'),
    );

    Http::assertSent(fn ($request) => $request->url() === 'https://textbelt.com/text'
        && $request['phone'] === '5555555555'
        && $request['message'] === 'Hello world'
        && $request['key'] === 'textbelt');
});

it('throws instead of reporting success when textbelt refuses the message', function () {
    Http::fake([
        'textbelt.com/*' => Http::response(['success' => false, 'quotaRemaining' => 0, 'error' => 'Out of quota']),
    ]);

    expect(fn () => app(TextbeltSmsProvider::class)->send(
        new NotificationDto(recipient: '5555555555', content: 'Hello world'),
    ))->toThrow(RuntimeException::class, 'Out of quota');
});

/*
| Same proof as the channel test, one level down: a new sms provider is added
| from here, with no change to SmsChannel, the interface, or any app class.
*/
it('runs a brand new sms provider without modifying any existing class', function () {
    $provider = new class implements SmsProviderInterface
    {
        /** @var array<int, NotificationDto> */
        public array $sent = [];

        public function send(NotificationDto $notification): void
        {
            $this->sent[] = $notification;
        }
    };

    config([
        'notifications.sms.providers.test' => $provider::class,
        'notifications.sms.default' => 'test',
    ]);
    app()->instance($provider::class, $provider);

    app(NotificationDispatcher::class)->send(
        'sms',
        new NotificationDto(recipient: '5555555555', content: 'Your order shipped'),
    );

    expect($provider->sent)
        ->toHaveCount(1)
        ->and($provider->sent[0]->recipient)->toBe('5555555555');
});

it('accepts an sms notification over http', function () {
    Log::spy();

    $this->postJson('/api/notifications', [
        'channel' => 'sms',
        'to' => '5555555555',
        'body' => 'Your order shipped.',
    ])->assertOk()->assertJson(['status' => 'success']);

    Log::shouldHaveReceived('info')->once();
});

/*
| Textkit is the second real vendor. It agrees with Textbelt on the interface and
| on nothing else: bearer token instead of a key field, JSON to/from/body instead
| of phone/message, and a nested error object instead of a plain string.
*/

it('posts to textkit with a bearer token and json fields', function () {
    config([
        'services.textkit.key' => 'tk-test-key',
        'services.textkit.endpoint' => 'https://api.textkit.test/v1/sms',
        'services.textkit.from' => 'MyApp',
    ]);
    Http::fake(['api.textkit.test/*' => Http::response(['id' => 'abc123'])]);

    app(TextkitSmsProvider::class)->send(
        new NotificationDto(content: 'Hello world', recipient: '5555555555'),
    );

    Http::assertSent(fn ($request) => $request->url() === 'https://api.textkit.test/v1/sms'
        && $request['to'] === '5555555555'
        && $request['from'] === 'MyApp'
        && $request['body'] === 'Hello world'
        && $request->hasHeader('Authorization', 'Bearer tk-test-key'));
});

it('surfaces the message when textkit returns a nested error', function () {
    config(['services.textkit.endpoint' => 'https://api.textkit.test/v1/sms']);
    Http::fake([
        'api.textkit.test/*' => Http::response(['error' => ['message' => 'Invalid phone number']]),
    ]);

    expect(fn () => app(TextkitSmsProvider::class)->send(
        new NotificationDto(content: 'Hello', recipient: '123'),
    ))->toThrow(RuntimeException::class, 'Invalid phone number');
});
