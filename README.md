<!-- After your first push, uncomment and swap in your USERNAME/REPO:
[![tests](https://github.com/USERNAME/REPO/actions/workflows/tests.yml/badge.svg)](https://github.com/USERNAME/REPO/actions/workflows/tests.yml)
-->

# Notification System

**A Laravel service for sending notifications over several channels and several vendors — built so that adding a new channel or vendor means *adding files, never editing existing ones*.**

That claim is not a design intention written in a README. There is a test that proves it, and a third channel was added afterwards without touching a single existing class.

| | |
|---|---|
| **Stack** | PHP 8.3+ · Laravel 13 · Pest |
| **Design** | Two config-driven axes — *channel* (how) and *provider* (which vendor) — behind interfaces |
| **Tests** | 14, passing. No network, no database, no vendor credentials needed |
| **Docs** | [Design notes in English **and** Arabic](docs/refactor-notes.md) |

## The problem this design avoids

Almost every notification feature starts like this:

```php
if ($type === 'email')      { /* send mail */ }
elseif ($type === 'sms')    { /* send sms */ }
```

One class, and now every new channel, every vendor swap, and every message-format change means editing it — and re-testing everything that touches it. The conditional is the design.

This project separates the two questions that were tangled together:

| Axis | Question it answers | Values |
|---|---|---|
| **Channel** | *How* is the person reached? | `mail`, `sms`, `slack` |
| **Mail provider** | *Which vendor* sends the email? | `mailgun`, `smtp` |
| **Sms provider** | *Which vendor* sends the text? | `log`, `textbelt`, `textkit` |

Each axis is a config map of name → class, and one resolver turns a name into an object.

## Architecture

```
HTTP POST /api/notifications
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

`NotificationResolver` is the **only** class that reads config, touches the container, and checks a type. Everything above it depends on interfaces; everything below it is a vendor detail. When a vendor changes, one class changes.

## SOLID, concretely

| Principle | Where it shows up |
|---|---|
| **SRP** | The request validates, the controller orchestrates, the dispatcher picks, the resolver resolves, the channel routes, the provider sends. One reason to change each. |
| **OCP** | A new channel or provider is a new class plus one config line. Verified by a test, not by a comment. |
| **LSP** | Every implementation honours the whole contract — including optional fields. A provider that cannot accept a valid notification is a bug, and one was found and fixed this way. |
| **ISP** | `NotificationChannelInterface` is one method with one argument. Nothing was split for the sake of splitting. |
| **DIP** | The core depends on interfaces. Vendors are reached through Laravel's `Mail` and `Http` facades — never a vendor SDK — so no vendor type leaks into the domain. |

## Project structure

```
app/
├── Contracts/                     the interfaces everything depends on
│   ├── NotificationChannelInterface.php
│   ├── MailProviderInterface.php
│   └── SmsProviderInterface.php
├── Dto/NotificationDto.php        what a notification is — never who sends it
├── Http/
│   ├── Controllers/NotificationController.php
│   └── Requests/SendNotificationRequest.php
└── Services/Notification/
    ├── NotificationDispatcher.php  picks the channel
    ├── NotificationResolver.php    config → container → type check
    ├── Channels/                   one class per medium
    ├── Mail/                       one class per email vendor
    ├── Sms/                        one class per sms vendor
    └── Slack/                      one class per chat vendor

config/notifications.php           which class serves which name
config/services.php                vendor credentials
docs/refactor-notes.md             design notes, English + Arabic
tests/Feature/                     the tests that prove the design
```

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan test
```

No database, no API keys, and no internet connection are required — the suite uses SQLite in memory and fakes every outbound HTTP call.

## API

```bash
php artisan serve

curl -X POST http://localhost:8000/api/notifications \
  -H 'Content-Type: application/json' \
  -d '{
        "channel": "mail",
        "to": "customer@example.com",
        "subject": "Order shipped",
        "body": "Your order is on its way."
      }'
```

| Field | Required | Notes |
|---|---|---|
| `channel` | yes | the channel **name** — `mail`, `sms`, `slack`, or any name in `config/notifications.php` |
| `body` | yes | the message text |
| `to` | no | email address or phone number; Slack needs none, it posts to a webhook |
| `subject` | no | used by mail channels only |
| `provider` | no | override the configured vendor for this one call |

```json
{ "status": "success", "message": "Notification sent." }
```

An unknown channel or provider name is the caller's mistake, so it answers **422** — not a 500:

```json
{ "status": "error", "message": "Nothing is configured at [notifications.channels.carrier-pigeon]." }
```

## Configuration

| Variable | Purpose |
|---|---|
| `NOTIFICATION_MAIL_PROVIDER` | default mail vendor (`mailgun`, `smtp`) |
| `NOTIFICATION_SMS_PROVIDER` | default sms vendor (`log`, `textbelt`, `textkit`) |
| `MAILGUN_DOMAIN`, `MAILGUN_SECRET` | Mailgun credentials |
| `TEXTBELT_KEY` | Textbelt key. The literal `textbelt` is the free tier — **one message per day** |
| `TEXTKIT_API_KEY`, `TEXTKIT_ENDPOINT`, `TEXTKIT_FROM` | Textkit credentials |
| `SLACK_WEBHOOK_URL` | Slack incoming webhook URL |

`log` is the default sms provider, so local work never touches the network or spends the free tier. Set `NOTIFICATION_SMS_PROVIDER=textbelt` to send a real message.

## Extending it

**A new channel — two steps, no existing class changes:**

1. Create `app/Services/Notification/Channels/YourChannel.php` implementing `NotificationChannelInterface`.
2. Add one line to `config/notifications.php`:

```php
'yourchannel' => YourChannel::class,
```

**A new provider — two steps, no existing class changes:**

1. Create the class implementing `MailProviderInterface` or `SmsProviderInterface`.
2. Add one line under `notifications.mail.providers` or `notifications.sms.providers`.

Read credentials from `config/services.php`, never from the DTO, so a notification stays vendor-neutral.

Both recipes are already proven in this repo: `SlackChannel` and `TextkitSmsProvider` were each added exactly this way.

## Tests

```bash
php artisan test        # 14 tests, 24 assertions
```

| File | What it proves |
|---|---|
| `NotificationExtensionTest` | A third channel, defined **inside the test file**, runs through the untouched dispatcher. No file under `app/` is modified. |
| `SmsChannelTest` | Two vendors with opposite API shapes behind one interface — form fields + plain-string errors vs. bearer token + JSON + nested errors — plus a fourth provider invented inside the test. |
| `SlackChannelTest` | The webhook payload, failure handling, and a channel that needs no recipient at all. |

## Further reading

[`docs/refactor-notes.md`](docs/refactor-notes.md) — every design decision, the bugs found along the way (including a `"1" === 1` comparison that silently broke the endpoint), and the reasoning behind each fix. Written **bilingually, English and Arabic side by side**.

## Known limitations

Documented rather than hidden — a design still has edges, and knowing where they are is part of the design:

- **`recipient` is optional on the DTO but required by mail and sms.** Slack needs no destination, so the field became nullable — but omitting it for mail fails deep inside the mailer rather than at the boundary.
- **`SlackChannel` injects its provider concretely.** It is the one axis without a provider interface and a config map, so a second chat vendor would mean editing it.
- **The payment gateway half of this exercise is not built yet.**

## License

[MIT](LICENSE)
