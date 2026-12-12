<?php

use App\Dto\NotificationDto;
use App\Services\Notification\NotificationDispatcher;
use App\Services\Notification\Slack\SlackWebhookProvider;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->webhook = 'https://hooks.slack.com/services/T000/B000/xxxxxxxx';
    config(['services.slack.url' => $this->webhook]);
});

it('posts the message text to the slack webhook', function () {
    Http::fake(['hooks.slack.com/*' => Http::response('ok')]);

    app(SlackWebhookProvider::class)->send(new NotificationDto(content: 'Deploy finished'));

    Http::assertSent(fn ($request) => $request->url() === $this->webhook
        && $request['text'] === 'Deploy finished');
});

/*
| Slack answers "ok" as plain text on success and a non-JSON body on failure, so
| checking for an "error" key alone would report success for a 404 webhook.
*/
it('throws instead of reporting success when slack rejects the post', function () {
    Http::fake(['hooks.slack.com/*' => Http::response('no_service', 404)]);

    expect(fn () => app(SlackWebhookProvider::class)->send(
        new NotificationDto(content: 'Deploy finished'),
    ))->toThrow(RuntimeException::class, 'Slack rejected the notification');
});

/*
| Slack is the third channel and the only one that needs no recipient — it posts
| to a webhook URL instead. This is why "recipient" is optional on the DTO.
*/
it('sends through the dispatcher with no recipient', function () {
    Http::fake(['hooks.slack.com/*' => Http::response('ok')]);

    app(NotificationDispatcher::class)->send(
        'slack',
        new NotificationDto(content: 'Deploy finished'),
    );

    Http::assertSent(fn ($request) => $request['text'] === 'Deploy finished');
});
