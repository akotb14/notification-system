# Notification System — Refactor Notes

# نظام الإشعارات — ملاحظات إعادة الهيكلة

> **Bilingual document.** Every section is written in English first, then in Arabic.
> **مستند ثنائي اللغة.** كل قسم مكتوب بالإنجليزية أولًا، ثم بالعربية.

---

## 1. Summary / الملخّص

**English**
This refactor fixed one critical bug, removed one redundant layer, and moved the code
back onto Laravel conventions. The core design you built — separating *channel* from
*mail provider* — was correct and was kept. Nothing new was abstracted; the refactor
deletes more code than it adds.

**العربية**
أصلحت هذه إعادة الهيكلة خطأً جسيمًا واحدًا، وحذفت طبقة زائدة، وأعادت الكود إلى
أعراف Laravel المعتادة. التصميم الأساسي الذي بنيته — الفصل بين *القناة* و*مزوّد
البريد* — كان صحيحًا وتم الحفاظ عليه. لم نُضِف أي تجريد جديد؛ بل إن إعادة الهيكلة
تحذف كودًا أكثر مما تضيف.

---

## 2. The critical bug / الخطأ الجسيم

**English**
The old route chose a channel using a magic number:

```php
if ($validated['number'] === 1)      { $channel = "mail"; }
else if ($validated["number"] === 2) { $channel = "sms"; }
```

`$request->validate()` **does not convert types**. The `numeric` rule *checks* that the
value looks like a number; it does not turn `"1"` into `1`. For a normal form post the
value is the string `"1"`, and `"1" === 1` is `false` in PHP. Both branches were
skipped, `$channel` stayed empty, and the resolver threw
`Nothing is configured at [notifications.channels.]`.

The endpoint only worked if the client sent JSON with a real integer.

**العربية**
كان المسار القديم يختار القناة باستخدام رقم سحري (magic number):

```php
if ($validated['number'] === 1)      { $channel = "mail"; }
else if ($validated["number"] === 2) { $channel = "sms"; }
```

دالة `$request->validate()` **لا تحوّل أنواع البيانات**. القاعدة `numeric` تتحقّق فقط
من أن القيمة تبدو رقمًا، لكنها لا تحوّل النص `"1"` إلى الرقم `1`. عند إرسال نموذج
عادي تكون القيمة نصًا `"1"`، و`"1" === 1` تساوي `false` في PHP. لذلك لا يتحقّق أي
شرط، وتبقى `$channel` فارغة، فيرمي المُحلِّل الخطأ:
`Nothing is configured at [notifications.channels.]`.

لم يكن المسار يعمل إلا إذا أرسل العميل JSON برقم صحيح فعليًا.

**The fix / الحل**

The client now sends the channel **name**, and PHP never has to guess:

```php
'channel' => ['required', 'string', 'max:50'],
```

**Why this also fixes the architecture / لماذا يُصلح هذا المعمارية أيضًا**
The `if/elseif` chain was a second copy of the channel list. Adding `SlackChannel`
meant editing that chain — so "add a channel without modifying existing code" was
false. Deleting the chain makes the claim true.

سلسلة `if/elseif` كانت نسخة ثانية من قائمة القنوات. إضافة `SlackChannel` كانت
تتطلّب تعديل هذه السلسلة، لذلك كانت عبارة "أضف قناة دون تعديل كود موجود" غير صحيحة.
بحذف السلسلة أصبحت العبارة صحيحة.

---

## 3. The architecture now / المعمارية الآن

**English**
The path a notification travels:

```
HTTP POST /api/notifications
  └─ SendNotificationRequest      validation only
      └─ NotificationController   orchestration only
          └─ NotificationDispatcher        picks the channel by name
              └─ NotificationResolver      config → container → type check
                  ├─ MailChannel           the "email" medium
                  │   └─ NotificationResolver   picks the provider by name
                  │       └─ MailgunMailProvider / SmtpMailProvider
                  │           └─ Laravel Mail facade
                  ├─ SmsChannel            the "text message" medium
                  │   └─ NotificationResolver   picks the provider by name
                  │       └─ LogSmsProvider / TextbeltSmsProvider / TextkitSmsProvider
                  │           └─ the sms vendor
                  └─ SlackChannel          the "chat room" medium
                      └─ SlackWebhookProvider   (injected directly — see §11)
                          └─ slack.com webhook
```

Three axes, kept separate:

| Axis / المحور | Question it answers / السؤال الذي يجيب عنه | Values / القيم |
|---|---|---|
| **Channel / القناة** | *How* is the person reached? / كيف نصل إلى الشخص؟ | mail, sms, slack, (push…) |
| **Mail provider / مزوّد البريد** | *Which vendor* sends the email? / أي شركة ترسل البريد؟ | mailgun, smtp |
| **Sms provider / مزوّد الرسائل** | *Which vendor* sends the text? / أي شركة ترسل الرسالة النصية؟ | log, textbelt, textkit |

**العربية**
المسار الذي يسلكه الإشعار موضّح في المخطّط أعلاه. وهناك ثلاثة محاور منفصلة:
**القناة** تجيب عن سؤال "كيف نصل إلى الشخص؟" (بريد، رسالة نصية، إشعار تطبيق…)؛
**مزوّد البريد** يجيب عن سؤال "أي شركة ترسل البريد؟" (Mailgun، SMTP)؛
و**مزوّد الرسائل النصية** يجيب عن سؤال "أي شركة ترسل الرسالة النصية؟" (log، Textbelt، Textkit).
الحفاظ على هذا الفصل هو أقوى جزء في تصميمك.

---

## 4. Files / الملفات

### Added / ملفات جديدة

| File | Purpose / الغرض |
|---|---|
| `app/Http/Requests/SendNotificationRequest.php` | Validation, channel-agnostic / التحقّق من المدخلات، مستقل عن القناة |
| `app/Http/Controllers/NotificationController.php` | Replaces the route closure / بديل عن الـ closure في المسار |
| `app/Services/Notification/Mail/MailgunMailProvider.php` | Moved, null-subject safe / منقول، ويقبل موضوعًا فارغًا |
| `app/Services/Notification/Mail/SmtpMailProvider.php` | Moved, now actually sends / منقول، وأصبح يرسل فعلًا |
| `app/Contracts/SmsProviderInterface.php` | The sms equivalent of the mail provider contract / مقابل `MailProviderInterface` للرسائل النصية |
| `app/Services/Notification/Sms/LogSmsProvider.php` | Writes to the log — free and offline, the default / يكتب في السجل، مجاني وبلا شبكة، وهو الافتراضي |
| `app/Services/Notification/Sms/TextbeltSmsProvider.php` | Real SMS via the free textbelt.com key / رسائل حقيقية عبر مفتاح textbelt.com المجاني |
| `app/Services/Notification/Sms/TextkitSmsProvider.php` | Real SMS via bearer-token API (key/endpoint/from in config) / رسائل حقيقية عبر واجهة برمز حامل |
| `app/Services/Notification/Channels/SlackChannel.php` | The third channel, added exactly as §7 describes / القناة الثالثة، أُضيفت تمامًا كما يشرح §7 |
| `app/Services/Notification/Slack/SlackWebhookProvider.php` | Posts `{"text": …}` to a Slack webhook URL / يرسل `{"text": …}` إلى رابط ويب هوك |
| `tests/Feature/NotificationExtensionTest.php` | The proof of extensibility (channels) / إثبات قابلية التوسّع (القنوات) |
| `tests/Feature/SmsChannelTest.php` | The proof of extensibility (sms providers) / إثبات قابلية التوسّع (مزوّدو الرسائل) |
| `docs/refactor-notes.md` | This document / هذا المستند |

### Deleted / ملفات محذوفة

| File | Why / السبب |
|---|---|
| `app/Providers/MailProviders/MailProviderManager.php` | Zero-value pass-through, and a duplicate of `NotificationDispatcher` / طبقة تمرير بلا قيمة، ومكرّرة لـ `NotificationDispatcher` |
| `app/Providers/MailProviders/` (directory) | Reserved by Laravel for ServiceProviders / مجلد مخصّص في Laravel لـ ServiceProviders |
| `routes/web.php` | This app has no web routes. The route moved to `routes/api.php`, which drops the session and CSRF middleware entirely / لا مسارات ويب في هذا التطبيق. انتقل المسار إلى `routes/api.php`، وهذا يُسقط وسيطات الجلسة و CSRF تمامًا |

### Changed / ملفات معدّلة

| File | Change / التغيير |
|---|---|
| `routes/api.php` | Route closure → controller. Lives in the `api` group now, so the path is `POST /api/notifications` and there is no web session or CSRF middleware at all |
| `app/Services/Notification/Channels/MailChannel.php` | Absorbed the deleted manager / استوعب المدير المحذوف |
| `app/Services/Notification/NotificationResolver.php` | Better errors, generic return type / رسائل خطأ أوضح، ونوع إرجاع عام |
| `app/Services/Notification/NotificationDispatcher.php` | Readability only / تحسين القراءة فقط |
| `app/Contracts/MailProviderInterface.php` | Parameter name consistency / توحيد اسم المعامل |
| `config/notifications.php` | New namespaces, `mail.default`, and the whole `sms` block / مسارات أسماء جديدة، و`mail.default`، وكتلة `sms` كاملة |
| `app/Services/Notification/Channels/SmsChannel.php` | Was an empty stub; now resolves a provider / كان هيكلًا فارغًا، وأصبح يحلّ المزوّد |
| `config/services.php`, `.env.example` | Textbelt key, and the missing Mailgun keys / مفتاح Textbelt، ومفاتيح Mailgun الناقصة |

**Unchanged on purpose / لم يتغيّر عمدًا**
- `app/Dto/NotificationDto.php` — the same DTO carries mail and sms / الكائن نفسه يحمل البريد والرسالة النصية
- `app/Contracts/NotificationChannelInterface.php` — one argument was enough for both / معامل واحد كفى للقناتين
- `app/Services/Notification/NotificationResolver.php` — absorbed the whole sms axis untouched / استوعب محور الرسائل كاملًا دون أي تعديل
- `app/Services/Notification/NotificationDispatcher.php` — never learned that sms exists / لم يعرف أبدًا بوجود قناة الرسائل

---

## 5. SOLID in this project / مبادئ SOLID في هذا المشروع

### SRP — Single Responsibility / المسؤولية الواحدة

| Class / الكلاس | Its one job / مهمّته الواحدة |
|---|---|
| `SendNotificationRequest` | Validate input / التحقّق من المدخلات |
| `NotificationController` | Translate HTTP to a domain call / تحويل طلب HTTP إلى نداء منطقي |
| `NotificationDispatcher` | Choose the channel / اختيار القناة |
| `NotificationResolver` | Turn a config name into an instance / تحويل اسم من الإعدادات إلى كائن |
| `MailChannel` | Own the email medium / مسؤولية وسط البريد الإلكتروني |
| `MailgunMailProvider` | Talk to Mailgun / التعامل مع Mailgun |
| `SmsChannel` | Own the text-message medium / مسؤولية وسط الرسائل النصية |
| `TextbeltSmsProvider` | Talk to Textbelt / التعامل مع Textbelt |
| `TextkitSmsProvider` | Talk to Textkit / التعامل مع Textkit |
| `SlackChannel` | Own the chat-room medium / مسؤولية وسط الدردشة |
| `SlackWebhookProvider` | Talk to Slack / التعامل مع Slack |

**English:** Before, `NotificationDispatcher` and `MailProviderManager` were the same
class twice — same config lookup, same container call, same `instanceof` check. Now
`NotificationResolver` owns that behaviour once.

**العربية:** سابقًا كان `NotificationDispatcher` و`MailProviderManager` نسختين من
الكلاس نفسه: نفس قراءة الإعدادات، ونفس نداء الحاوية، ونفس فحص `instanceof`. الآن
يملك `NotificationResolver` هذا السلوك مرة واحدة فقط.

### OCP — Open/Closed / مفتوح للتوسّع، مغلق للتعديل

**English:** Adding a channel or a provider means **adding** a config key and a class —
never editing `NotificationDispatcher`, `MailChannel`, or the interfaces.

**العربية:** إضافة قناة أو مزوّد تعني **إضافة** مفتاح في الإعدادات وكلاس جديد، دون
تعديل `NotificationDispatcher` أو `MailChannel` أو الواجهات إطلاقًا.

### LSP — Liskov Substitution / قابلية الاستبدال

**English:** Every implementation honours the full contract. The old
`MailgunMailProvider` broke this: `NotificationDto::$subject` is nullable, but
`$message->subject()` rejects `null`, so a legal notification crashed with a
`TypeError`. It now sets the subject only when one exists.

**العربية:** كل تنفيذ يحترم العقد بالكامل. كان `MailgunMailProvider` القديم يخالف هذا:
الحقل `$subject` يقبل `null`، لكن `$message->subject()` يرفض `null`، فكان إشعار
مشروع ينهار بخطأ `TypeError`. الآن لا يُضبط الموضوع إلا عند وجوده فعلًا.

### ISP — Interface Segregation / فصل الواجهات

**English:** `NotificationChannelInterface` is one method with one argument.
`MailProviderInterface` receives the whole DTO — that is correct, because a mail
provider genuinely needs the recipient, the content and the subject. **Do not split
it.** Smaller interfaces would add types without removing any real dependency.

**العربية:** واجهة `NotificationChannelInterface` تتكوّن من دالة واحدة بمعامل واحد.
أما `MailProviderInterface` فتستقبل كائن الـ DTO كاملًا، وهذا صحيح لأن مزوّد البريد
يحتاج فعلًا إلى المستلم والمحتوى والموضوع. **لا تقسّمها.** تقسيمها سيضيف أنواعًا
جديدة دون إزالة أي اعتماد حقيقي.

### DIP — Dependency Inversion / قلب الاعتماد

**English:** The core depends on interfaces, never on concrete vendors:
- `NotificationDispatcher` → `NotificationChannelInterface`
- `MailChannel` → `MailProviderInterface`
- `SmsChannel` → `SmsProviderInterface`
- `MailgunMailProvider` → Laravel's `Mail` facade, **not** the Mailgun SDK
- `SlackChannel` → **the one exception.** It takes the concrete `SlackWebhookProvider`
  in its constructor: no `SlackProviderInterface`, no `slack.providers` map. It works,
  but it is the only channel that cannot have a second vendor without being edited —
  see §11.

The two remaining leaks at the edges were closed: the HTTP layer no longer names
`"mailgun"`, and `MailChannel` falls back to `config('notifications.mail.default')`.
The sms axis has its own fallback: `config('notifications.sms.default')`, so a
notification that does not name a provider is routed exactly like mail.

**العربية:** يعتمد صميم النظام على الواجهات، لا على مزوّدين محدّدين:
- `NotificationDispatcher` يعتمد على `NotificationChannelInterface`
- `MailChannel` يعتمد على `MailProviderInterface`
- `SmsChannel` يعتمد على `SmsProviderInterface`
- `MailgunMailProvider` يعتمد على واجهة `Mail` في Laravel، **لا** على مكتبة Mailgun
- `SlackChannel` → **الاستثناء الوحيد.** فهو يأخذ `SlackWebhookProvider` الملموس في
  بانية: لا `SlackProviderInterface` ولا خريطة `slack.providers`. وهو يعمل، لكنه
  القناة الوحيدة التي لا يمكن إضافة شركة ثانية لها دون تعديلها — انظر §11.

وقد أُغلق التسريبان المتبقيان عند الأطراف: فطبقة HTTP لم تعد تذكر `"mailgun"`،
ويستخدم `MailChannel` القيمة الافتراضية `config('notifications.mail.default')`.
ولمحور الرسائل النصية قيمته الافتراضية الخاصة: `config('notifications.sms.default')`،
فيُوجَّه الإشعار الذي لا يسمّي مزوّدًا بنفس طريقة البريد تمامًا.

---

## 6. The test that proves extensibility / الاختبار الذي يثبت قابلية التوسّع

**English**
`tests/Feature/NotificationExtensionTest.php` defines a **third channel inside the
test file** — a push channel — and runs it through the existing dispatcher. No file
under `app/` is modified. `tests/Feature/SmsChannelTest.php` does the same thing one
level down, with a **fourth sms provider invented inside the test**. Eight tests:

1. a brand-new channel works through the existing dispatcher;
2. an unknown channel fails with the exact missing config key;
3. a notification without a subject sends mail instead of crashing;
4. the HTTP endpoint accepts a notification with no magic number;
5. textbelt receives the right payload, and the free key;
6. a textbelt refusal throws instead of reporting success;
7. a brand-new sms provider works without touching `SmsChannel`;
8. the HTTP endpoint sends sms end to end.

**العربية**
يعرّف ملف `tests/Feature/NotificationExtensionTest.php` **قناة ثالثة داخل ملف
الاختبار نفسه** — وهي قناة إشعارات التطبيق (push) — ثم يشغّلها عبر المُوزِّع
الموجود. ولا يُعدَّل أي ملف تحت `app/`. ويفعل ملف `tests/Feature/SmsChannelTest.php`
الشيء نفسه على مستوى أدنى، عبر **مزوّد رسائل رابع يُخترع داخل الاختبار**. وهي
ثمانية اختبارات:

1. قناة جديدة كليًا تعمل عبر المُوزِّع الموجود؛
2. قناة غير معروفة تفشل وتُظهر مفتاح الإعدادات الناقص بدقّة؛
3. إشعار بلا موضوع يُرسل بدل أن ينهار؛
4. نقطة HTTP تستقبل إشعارًا دون أي رقم سحري؛
5. Textbelt يستقبل الحقول الصحيحة والمفتاح المجاني؛
6. رفض Textbelt يرمي استثناءً بدل الإبلاغ عن نجاح؛
7. مزوّد رسائل جديد كليًا يعمل دون لمس `SmsChannel`؛
8. نقطة HTTP ترسل رسالة نصية من البداية إلى النهاية.

**Run them / لتشغيلها:**

```bash
php artisan test
php artisan test --filter=NotificationExtension
```

---

## 7. Add a new channel / كيف تضيف قناة جديدة

**English — three steps, zero edits to existing classes:**

1. Create `app/Services/Notification/Channels/SlackChannel.php` implementing
   `NotificationChannelInterface`.
2. Add one line to `config/notifications.php`:
   `'slack' => SlackChannel::class,`
3. Send with `$dispatcher->send('slack', $notification);`

Nothing else changes. If your new channel needs a vendor, repeat the same pattern one
level down (a `SlackProviderInterface` plus a config map), exactly as mail does.

**This is no longer a hypothetical.** `SlackChannel` was added exactly this way — a new
class plus one config line — with no edit to `NotificationDispatcher`, `MailChannel`,
`SmsChannel`, or the interfaces. The third channel arrived and nothing existing moved,
which is what §2 promised. It just skipped the last step: no `SlackProviderInterface`
and no `slack.providers` map yet.

**العربية — ثلاث خطوات، دون تعديل أي كلاس موجود:**

1. أنشئ `app/Services/Notification/Channels/SlackChannel.php` يُنفّذ
   `NotificationChannelInterface`.
2. أضف سطرًا واحدًا إلى `config/notifications.php`:
   `'slack' => SlackChannel::class,`
3. أرسل عبر `$dispatcher->send('slack', $notification);`

لا يتغيّر أي شيء آخر. وإذا احتاجت القناة الجديدة مزوّدًا، فكرّر النمط نفسه في
المستوى الأدنى (واجهة `SlackProviderInterface` مع خريطة في الإعدادات)، تمامًا كما
يفعل البريد.

---

## 8. Add a new provider / كيف تضيف مزوّدًا جديدًا

Adding a provider is the same one-level-down version of adding a channel: a class
that does one vendor's job, plus one config line. The resolver, the channel, and the
DTO do not change — that is the point of the exercise.

**English — mail provider, two steps:**

1. Create the class under `app/Services/Notification/Mail/` implementing
   `MailProviderInterface`.
2. Add one line under `notifications.mail.providers` in `config/notifications.php`:
   `'resend' => ResendMailProvider::class,`

**English — sms provider, two steps:**

1. Create the class under `app/Services/Notification/Sms/` implementing
   `SmsProviderInterface`. Read everything it needs (key, endpoint, sender) from
   `config/services.php`, never from the DTO, so a notification stays vendor-neutral.
2. Add one line under `notifications.sms.providers` in `config/notifications.php`:
   `'yourprovider' => YourSmsProvider::class,`
   then, if you want it used by default, set its name in
   `NOTIFICATION_SMS_PROVIDER`.

That is exactly how `TextkitSmsProvider` was added after the fact — a new class plus
one config line, with no edit to `SmsChannel`.

**العربية — مزوّد بريد، خطوتان:**

1. أنشئ الكلاس تحت `app/Services/Notification/Mail/` الذي يُنفّذ `MailProviderInterface`.
2. أضف سطرًا واحدًا تحت `notifications.mail.providers` في `config/notifications.php`:
   `'resend' => ResendMailProvider::class,`

**العربية — مزوّد رسائل نصية، خطوتان:**

1. أنشئ الكلاس تحت `app/Services/Notification/Sms/` الذي يُنفّذ `SmsProviderInterface`.
   واقرأ كل ما يحتاجه (المفتاح والرابط والمرسِل) من `config/services.php`، أبدًا من
   الـ DTO، حتى يبقى الإشعار محايدًا من حيث الشركة.
2. أضف سطرًا واحدًا تحت `notifications.sms.providers` في `config/notifications.php`:
   `'yourprovider' => YourSmsProvider::class,`
   ثم، إن أردت استخدامه افتراضيًا، ضع اسمه في `NOTIFICATION_SMS_PROVIDER`.

وهكذا أُضيف `TextkitSmsProvider` لاحقًا بالضبط: كلاس جديد وسطر واحد في الإعدادات،
دون أي تعديل على `SmsChannel`.

---

## 9. SMS and the free provider / الرسائل النصية والمزوّد المجاني

**English**

SMS is built exactly like mail, one level down. A channel picks a provider by name
from config, and the provider does the sending. Adding the whole sms axis required
**no change** to the DTO, the channel interface, the resolver, or the dispatcher — a
good sign the abstraction was in the right place.

Three providers ship:

| Provider | What it does / ما يفعله | Costs money? / هل يكلّف مالًا؟ |
|---|---|---|
| `log` | writes the message to `storage/logs/laravel.log` | no |
| `textbelt` | sends a real SMS through [textbelt.com](https://textbelt.com) | no, within the free tier |
| `textkit` | sends through a bearer-token API (`TEXTKIT_…` env keys) | depends on your Textkit plan |

**The free provider (Textbelt).** One HTTP call:

- `POST https://textbelt.com/text`
- form fields `phone`, `message`, `key`
- the literal key `textbelt` is the **free tier: one message per day**
- a refusal comes back as `{"success": false, "error": "..."}`

The provider throws a `RuntimeException` on a refusal. It does **not** report success
for a message that was not sent — that was the bug we removed from the SMTP provider.

**Textkit is the third provider, shaped differently on purpose.** Where Textbelt
takes a form-encoded `phone`/`message`/`key` and answers `{"success": …}`, Textkit
takes a bearer token and JSON fields `to`/`from`/`body`, and answers with an `error`
object. Two vendors that disagree about everything except the contract — that is the
test of the abstraction, and both sides of it now exist in this repo. Its credentials
live under `services.textkit` (`TEXTKIT_API_KEY`, `TEXTKIT_ENDPOINT`, `TEXTKIT_FROM`),
the same pattern as `services.textbelt`.

**The default is `log`**, so your local runs and the test suite never touch the
network and never spend the one free message. To send for real:

```dotenv
NOTIFICATION_SMS_PROVIDER=textbelt
```

or for one call only, name the provider on the DTO:

```php
new NotificationDto(recipient: '5555555555', content: 'Hi', provider: 'textbelt')
```

**العربية**

بُنيت قناة الرسائل النصية تمامًا كالبريد، بُعدًا واحدًا للأسفل. القناة تختار المزوّد
بالاسم من الإعدادات، والمزوّد يقوم بالإرسال. وإضافة محور الرسائل بالكامل **لم تتطلّب
أي تعديل** على كائن الـ DTO، ولا على واجهة القناة، ولا على `NotificationResolver`، ولا
على `NotificationDispatcher` — وهذه علامة جيدة على أن التجريد في مكانه الصحيح.

وهناك ثلاثة مزوّدين جاهزين:

| المزوّد | ما يفعله | هل يكلّف مالًا؟ |
|---|---|---|
| `log` | يكتب الرسالة في `storage/logs/laravel.log` | لا |
| `textbelt` | يرسل رسالة نصية حقيقية عبر [textbelt.com](https://textbelt.com) | لا، ضمن الحد المجاني |
| `textkit` | يرسل عبر واجهة برمز حامل (`TEXTKIT_…`) | حسب باقة Textkit لديك |

**المزوّد المجاني (Textbelt).** نداء HTTP واحد:

- `POST https://textbelt.com/text`
- الحقول `phone` و`message` و`key`
- المفتاح `textbelt` الحرفي هو **الحد المجاني: رسالة واحدة في اليوم**
- وعند الرفض يأتي الرد بالشكل `{"success": false, "error": "..."}`

يرمي المزوّد استثناء `RuntimeException` عند الرفض، ولا يُبلّغ عن نجاح لرسالة لم تُرسل —
وهذا هو الخطأ نفسه الذي أزلناه من مزوّد SMTP.

**أما Textkit فهو المزوّد الثالث، وشكله مختلف عمدًا.** فحيث يأخذ Textbelt حقولًا
`phone`/`message`/`key` ويجيب بـ `{"success": …}`، يأخذ Textkit رمز حامل وحقول JSON
هي `to`/`from`/`body` ويجيب بكائن `error`. شركتان مختلفتان في كل شيء عدا العقد — وهذا
هو اختبار التجريد الحقيقي، وبات طرفاه موجودين في هذا المستودع. وبياناته تعيش تحت
`services.textkit` (`TEXTKIT_API_KEY` و`TEXTKIT_ENDPOINT` و`TEXTKIT_FROM`)، بالنمط
نفسه الخاص بـ `services.textbelt`.

**القيمة الافتراضية هي `log`**، حتى لا تلمس تشغيلاتك المحلية ولا مجموعة الاختبارات
الشبكة، ولا تستهلك الرسالة المجانية الوحيدة. وللإرسال الحقيقي:

```dotenv
NOTIFICATION_SMS_PROVIDER=textbelt
```

أو لنداء واحد فقط، سمِّ المزوّد داخل كائن الـ DTO:

```php
new NotificationDto(recipient: '5555555555', content: 'Hi', provider: 'textbelt')
```

---

## 10. Deliberately not changed / ما لم أغيّره عمدًا

**English**

| Item | Reason / السبب |
|---|---|
| `App\Dto\NotificationDto` → `App\DataTransferObjects\NotificationData` | Cosmetic churn across 6 files. Use your IDE's *Rename Symbol* when you next open it. |
| `declare(strict_types=1)` on every file | Would change runtime coercion behaviour project-wide. Do it as one deliberate, tested commit — not as a side effect of a review. |
| Extracting a shared base for the two mail providers | They differ by one string today. Two implementations is the point of your exercise. Extract a base when a **third** provider appears. |
| Payment gateway | Still not started. That is the other half of your exercise. |

**العربية**

| العنصر | السبب |
|---|---|
| إعادة تسمية `App\Dto\NotificationDto` إلى `App\DataTransferObjects\NotificationData` | تغيير شكلي يمسّ ٦ ملفات. استخدم خاصية *Rename Symbol* في محرّرك عند فتح الملف لاحقًا. |
| إضافة `declare(strict_types=1)` لكل الملفات | يغيّر سلوك تحويل الأنواع في المشروع كله. اجعله التزامًا مستقلًا ومُختبَرًا، لا أثرًا جانبيًا لمراجعة. |
| إنشاء كلاس أب مشترك لمزوّدي البريد | الفرق بينهما اليوم نصّ واحد فقط، ووجود تنفيذين هو جوهر تمرينك. أنشئ الكلاس الأب عند ظهور **مزوّد ثالث**. |
| بوابة الدفع | لم تبدأ بعد، وهي النصف الآخر من التمرين. |

---

## 11. Trade-offs and risks / المقايضات والمخاطر

**English**

1. **Breaking API change.** The endpoint is `POST /api/notifications`. It was
   `/send-mail`, then `/notifications`, and it now sits in `routes/api.php`, so the
   `api` prefix applies and the web middleware group no longer wraps it. The field
   `number` is also now `channel` (carrying the name, e.g. `"mail"`). Update Postman,
   your frontend, and any saved requests.
2. **`from` is hardcoded per provider** via `config('mail.from.address')`. Fine for
   one sending identity; if different notifications need different senders, the DTO
   needs a `from` field.
3. **The default sms provider is `log`, so it does not text anyone.** That is
   deliberate: it keeps local development and the test suite offline and free. Set
   `NOTIFICATION_SMS_PROVIDER=textbelt` to send a real message. The free key allows
   **one per day**, and a refusal now throws instead of reporting success.
4. **`.env.example` ships `MAIL_MAILER=log`, but the providers request the `mailgun`
   and `smtp` mailers explicitly.** So local sending needs real Mailgun credentials,
   or you point the mailgun mailer at the `log` transport in `config/mail.php`:
   `'mailgun' => ['transport' => 'log'],` for local development only.
5. **The `instanceof` guard inside `NotificationResolver` is a runtime check.** It is
   correct and gives a clear error, but a static analyser (PHPStan/Larastan) would
   catch class/interface mismatches before you run anything. Worth adding later.
6. **`recipient` became optional, but mail and sms still need it.** `to` is `nullable`
   in the form so Slack can omit it, yet `MailgunMailProvider` passes it straight to
   `->to()` and both sms providers send it as `phone`/`to`. Post a mail notification
   with no `to` and you get a `TypeError` from inside the mailer instead of a clear
   error. Fix it where you prefer — a guard in `MailChannel`/`SmsChannel` keeps
   validation channel-agnostic and preserves §2's win, whereas a rule that names
   `slack` would reintroduce exactly the coupling §2 removed.
7. **`SlackChannel` is the only channel that bypasses `NotificationResolver`.** It
   injects the concrete `SlackWebhookProvider`, so there is no `slack.providers` map.
   Adding a second chat destination means editing `SlackChannel` — the one place in
   this design where "add, don't modify" does not hold.
8. **`GET /` was removed, so `tests/Feature/ExampleTest.php` now fails with a 404.**
   Either put the route back or delete that test — it asserts Laravel's stock welcome
   page, which this API-only app does not serve. Note there is no git repository here,
   so a deleted file is gone for good.
9. **`SLACK_WEBHOOK_URL` is unset in `.env.example`** (added as an empty placeholder).
   Until you fill it in, `config('services.slack.url')` is `null` and the Slack
   provider will fail on every send.

**العربية**

1. **تغيير يكسر التوافق.** نقطة النهاية الآن `POST /api/notifications`. كانت
   `/send-mail`، ثم `/notifications`، وهي الآن في `routes/api.php` فتُطبَّق عليها
   بادئة `api` ولم تعد تمرّ عبر مجموعة وسيطات الويب. كما أصبح الحقل `channel` بدل
   `number` (ويحمل الاسم مثل `"mail"`). حدّث Postman والواجهة الأمامية وأي طلبات
   محفوظة.
2. **قيمة `from` مثبّتة لكل مزوّد** عبر `config('mail.from.address')`. هذا مناسب
   لهويّة إرسال واحدة؛ وإذا احتاجت إشعارات مختلفة إلى مُرسِلين مختلفين، فيجب إضافة
   حقل `from` إلى الـ DTO.
3. **المزوّد الافتراضي للرسائل هو `log`، أي أنه لا يرسل رسالة حقيقية لأي شخص.** وهذا
   مقصود: ليبقى التطوير المحلي ومجموعة الاختبارات بلا شبكة وبلا تكلفة. اضبط
   `NOTIFICATION_SMS_PROVIDER=textbelt` لإرسال رسالة حقيقية. والمفتاح المجاني يسمح
   بـ**رسالة واحدة في اليوم**، وأي رفض يرمي استثناءً بدل الإبلاغ عن نجاح.
4. **ملف `.env.example` يضبط `MAIL_MAILER=log`، لكن المزوّدين يطلبون مزوّدي
   `mailgun` و`smtp` صراحةً.** لذلك يحتاج الإرسال المحلي إلى بيانات Mailgun حقيقية،
   أو غيّر وسيط mailgun إلى `log` في `config/mail.php` أثناء التطوير المحلي فقط:
   `'mailgun' => ['transport' => 'log'],`
5. **فحص `instanceof` داخل `NotificationResolver` فحص وقت تشغيل.** وهو صحيح ويعطي
   رسالة واضحة، لكن أدوات التحليل الساكن (PHPStan/Larastan) ستكتشف عدم توافق
   الكلاسات والواجهات قبل تشغيل أي شيء. يُستحسن إضافتها لاحقًا.
6. **أصبح حقل `recipient` اختياريًا، لكن البريد والرسائل ما زالا يحتاجانه.** الحقل `to`
   صار `nullable` في النموذج حتى تستطيع قناة Slack حذفه، لكن `MailgunMailProvider`
   يمرّره مباشرة إلى `->to()`، ومزوّدا الرسائل يرسلانه كـ `phone`/`to`. أرسل إشعار
   بريد دون `to` فتحصل على `TypeError` من داخل مكتبة البريد بدل رسالة خطأ واضحة.
   وأصلحه حيث تفضّل — حارس داخل `MailChannel`/`SmsChannel` يُبقي التحقّق محايدًا
   للقناة ويحفظ مكسب §2، أما قاعدة تذكر `slack` بالاسم فسُعيد بالضبط الاقتران الذي
   أزاله §2.
7. **`SlackChannel` هي القناة الوحيدة التي تتجاوز `NotificationResolver`.** فهي تحقن
   `SlackWebhookProvider` الملموس، ولذلك لا توجد خريطة `slack.providers`. وإضافة
   وجهة دردشة ثانية تعني تعديل `SlackChannel` — وهو الموضع الوحيد في هذا التصميم
   الذي لا تصحّ فيه قاعدة "أضِف ولا تعدّل".
8. **حُذف المسار `GET /`، فأصبح `tests/Feature/ExampleTest.php` يفشل بخطأ 404.**
   إما أن تُعيد المسار، أو تحذف ذلك الاختبار — فهو يتحقّق من صفحة الترحيب الافتراضية
   في Laravel، وهذه الواجهة لا تقدّمها. ولاحظ أنه لا يوجد مستودع Git هنا، فالملف
   المحذوف يضيع نهائيًا.
9. **`SLACK_WEBHOOK_URL` غير مضبوط في `.env.example`** (أُضيف كقيمة فارغة). وإلى أن
   تملأه، ستكون `config('services.slack.url')` مساوية لـ `null`، وسيفشل مزوّد Slack
   في كل إرسال.

---

## 12. Recommended next steps / الخطوات التالية المقترحة

**English**

1. Give Slack the same shape as the other two axes — a `SlackProviderInterface` and a
   `notifications.slack.providers` map — so `SlackChannel` stops being the exception
   (§11.7). This is the same two-step recipe as §8.
2. Decide `tests/Feature/ExampleTest.php`: restore `GET /` or delete the test (§11.8).
   The suite is red until you pick one.
3. Guard the missing `recipient` for mail and sms (§11.6) — one clear error beats a
   `TypeError` from inside a vendor library.
4. Add tests for `SlackWebhookProvider` and `TextkitSmsProvider` — neither has one,
   and Slack is where the last copy-paste mistake hid.
5. Build the payment gateway half of the exercise — the same pattern, one level over.
6. Add per-channel validation so `to` can be checked as an email for the mail channel
   and as a phone number for sms.
7. Normalise phone numbers inside `SmsChannel` if you start sending internationally —
   Textbelt wants digits with a country code.
8. Add PHPStan/Larastan at level 5 or higher.
9. Rename `App\Dto` → `App\DataTransferObjects` with your IDE.

**العربية**

1. امنح Slack الشكل نفسه الذي للمحورين الآخرين — واجهة `SlackProviderInterface`
   وخريطة `notifications.slack.providers` — حتى تكفّ `SlackChannel` عن كونها
   الاستثناء (§11.7). وهي الوصفة ذاتها بخطوتين في §8.
2. احسم أمر `tests/Feature/ExampleTest.php`: أعد المسار `GET /` أو احذف الاختبار
   (§11.8). وتبقى مجموعة الاختبارات حمراء حتى تختار.
3. احرس حقل `recipient` الناقص في البريد والرسائل (§11.6) — فرسالة خطأ واحدة واضحة
   خير من `TypeError` من داخل مكتبة خارجية.
4. أضف اختبارات لـ `SlackWebhookProvider` و`TextkitSmsProvider` — فلا يوجد اختبار
   لأيّ منهما، وSlack هو المكان الذي اختبأ فيه آخر خطأ نسخ ولصق.
5. ابنِ نصف التمرين الخاص ببوابة الدفع — النمط نفسه، لكن على مستوى أعلى.
6. أضف تحقّقًا خاصًا بكل قناة، بحيث يُفحص `to` كبريد إلكتروني في قناة البريد وكـرقم
   هاتف في قناة الرسائل النصية.
7. وحّد صيغة أرقام الهواتف داخل `SmsChannel` إذا بدأت الإرسال الدولي — فـ Textbelt
   يحتاج أرقامًا مع رمز الدولة.
8. أضف PHPStan أو Larastan بمستوى ٥ أو أعلى.
9. أعد تسمية `App\Dto` إلى `App\DataTransferObjects` من داخل محرّكك.
