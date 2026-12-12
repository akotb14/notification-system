# Notification System — a SOLID exercise in Laravel

A small Laravel service that delivers notifications through several **channels** and
several **vendors**, built as a hands-on exercise in the SOLID principles.

The feature set is deliberately small. The point is a design property, and there is a
test that proves it: **adding a new channel or a new vendor means adding files, not
editing existing ones.**

## The problem this design avoids

The usual first version picks a channel with a conditional:

```php
if ($type === 'email')      { /* send mail */ }
elseif ($type === 'sms')    { /* send sms */ }
```

That one class now has a reason to change every time a channel is added, a vendor is
swapped, or a message format moves. This project splits it into separate axes instead.

## Design: three axes

| Axis | Question it answers | Values |
|---|---|---|
| **Channel** | *How* is the person reached? | `mail`, `sms`, `slack` |
| **Mail provider** | *Which vendor* sends the email? | `mailgun`, `smtp` |
| **Sms provider** | *Which vendor* sends the text? | `log`, `textbelt`, `textkit` |

```
HTTP POST /notifications
  └─ SendNotificationRequest      validation only
      └─ NotificationController   orchestration only
          └─ NotificationDispatcher        picks the channel by name
              └─ NotificationResolver      config → container → type check
                  ├─ MailChannel           the "email" medium
                  │   └─ NotificationResolver   picks the provider by name
                  │       └─ MailgunMailProvider / SmtpMailProvider
                  ├─ SmsChannel            the "text message" medium
                  │   └─ NotificationResolver
                  │       └─ LogSmsProvider / TextbeltSmsProvider / TextkitSmsProvider
                  └─ SlackChannel          the "chat room" medium
                      └─ SlackWebhookProvider
```

`NotificationResolver` is the only class that reads config, touches the container, and
checks a type. Everything above it depends on interfaces; everything below it is a
vendor detail.

## Keeping SOLID honest

| Principle | Where it shows up |
|---|---|
| **SRP** | Channel routes, provider sends, resolver resolves, request validates. Each class has one reason to change. |
| **OCP** | New channel or provider = new class + one config line. Proven by a test, not asserted in a README. |
| **LSP** | Every implementation honours the full contract, including optional fields. |
| **ISP** | `NotificationChannelInterface` is one method with one argument. Nothing was split for its own sake. |
| **DIP** | The core depends on interfaces; vendors are reached through Laravel's `Mail`/`Http` facades, never vendor SDKs. |

## Requirements

- PHP 8.3+
- Composer

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan test
```

The test suite uses SQLite in memory and fakes every outbound HTTP call, so it needs no
database, no network, and no vendor credentials.

## Configuration

Provider selection lives in `config/notifications.php`; credentials live in
`config/services.php`.

| Variable | Purpose |
|---|---|
| `NOTIFICATION_MAIL_PROVIDER` | default mail vendor (`mailgun`, `smtp`) |
| `NOTIFICATION_SMS_PROVIDER` | default sms vendor (`log`, `textbelt`, `textkit`) |
| `MAILGUN_DOMAIN`, `MAILGUN_SECRET` | mailgun credentials |
| `TEXTBELT_KEY` | textbelt key; the literal `textbelt` is the free tier (1 message/day) |
| `TEXTKIT_API_KEY`, `TEXTKIT_ENDPOINT`, `TEXTKIT_FROM` | textkit credentials |
| `SLACK_WEBHOOK_URL` | Slack incoming webhook URL |

`log` is the default sms provider so local work never touches the network or spends the
free tier. Set `NOTIFICATION_SMS_PROVIDER=textbelt` to send a real message.

## Sending a notification

```bash
curl -X POST http://localhost:8000/notifications \
  -H 'Content-Type: application/json' \
  -d '{"channel":"mail","to":"customer@example.com","subject":"Order shipped","body":"On its way."}'
```

`channel` is the channel *name*, not a number. `provider` is optional — omit it and the
channel's configured default is used.

## Adding a channel

1. Create `app/Services/Notification/Channels/YourChannel.php` implementing
   `NotificationChannelInterface`.
2. Add one line to `config/notifications.php`: `'yourchannel' => YourChannel::class,`.

No existing class changes. `SlackChannel` was added exactly this way.

## Adding a provider

1. Create the class implementing `MailProviderInterface` or `SmsProviderInterface`.
2. Add one line under `notifications.mail.providers` or `notifications.sms.providers`.

Read credentials from `config/services.php`, never from the DTO, so a notification stays
vendor-neutral. `TextkitSmsProvider` was added exactly this way.

## Tests

```bash
php artisan test
```

- `NotificationExtensionTest` — a third channel defined **inside the test file** runs
  through the existing dispatcher, with no file under `app/` modified.
- `SmsChannelTest` — textbelt and textkit payloads and error handling, a fourth provider
  invented inside the test, and the HTTP endpoint end to end.
- `SlackChannelTest` — the webhook payload, failure handling, and a channel that needs no
  recipient.

## Further reading

[`docs/refactor-notes.md`](docs/refactor-notes.md) — the design decisions, the bugs
found along the way, and the reasoning behind each one. Written in **English and
Arabic**, side by side.

## Known limitations

- `recipient` is optional on the DTO (Slack does not need one) but mail and sms do, so
  omitting it for those channels fails deeper in than it should.
- `SlackChannel` injects its provider concretely — it is the one axis without a provider
  interface and a config map.
- The payment gateway half of this exercise is not built yet.

## License

MIT
