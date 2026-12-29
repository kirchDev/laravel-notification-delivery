---
name: notification-delivery-development
description: 'Use kirchdev/laravel-notification-delivery for typed notifications, inboxes, channel preferences and suppression policies. Skip plain Laravel notifications that only need native channels.'
---

# Notification delivery development

Use this skill for requests like “Keep invitations in the inbox and respect each member’s mail
preference”. It covers the package's notification types, channels, inbox, settings and gate chain.

For “Send Laravel's built-in password reset email”, use Laravel directly.
That notification chooses its own channels in `via()` and needs no package type or preference.

## Declaring a type

Give each type a stable string key so renaming a class leaves stored rows readable. Put the
following enum and notification in separate files in the same application namespace. This example
uses no groups. For group preferences, return a case of your own `NotificationGroup` enum from
the static `group()` method.

```php
use KirchDev\NotificationDelivery\Contracts\NotificationGroup;
use KirchDev\NotificationDelivery\Contracts\NotificationType;
use KirchDev\NotificationDelivery\Enums\CoreChannel;
use KirchDev\NotificationDelivery\Support\NotificationDefinition;

enum OrganisationNotification: string implements NotificationType
{
    case MemberInvited = 'organisation.member.invited';
    case MemberRemoved = 'organisation.member.removed';

    public static function group(): ?NotificationGroup
    {
        return null;
    }

    public function definition(): NotificationDefinition
    {
        return match ($this) {
            self::MemberInvited => new NotificationDefinition(
                default: [CoreChannel::Live, CoreChannel::Mail],
                locked: [CoreChannel::Inbox],
            ),
            self::MemberRemoved => new NotificationDefinition(
                locked: [CoreChannel::Inbox],
            ),
        };
    }
}
```

- Put `inbox` in `locked` so it skips preferences and suppression. Locked channels remain
  available even when an explicit `available` list omits them.
- `default` enables channels unless the recipient says otherwise. When you set `available`,
  list the defaults you want to keep alongside any channels that recipients can opt into.
- `always` is on **and** skips the `SuppressionPolicy` unless the recipient says otherwise — a
  security alert that should not wait until the recipient is away. Unlike `locked`, a stored type or
  group row still wins over it.
- `broadcast: false` switches off the WebSocket fan-out for a bulk send that must not produce ten
  thousand events. A property of the type, never of a recipient's choice.
- Carrying more per type? Return a subclass of `NotificationDefinition` — covariant return types
  make that work without a second interface.

Extend `TypedNotification` and leave `via()` to the gate chain. The inbox needs a translation key
and its arguments. Mail renders the same message in the recipient's locale.

```php
use Illuminate\Notifications\Messages\MailMessage;
use KirchDev\NotificationDelivery\Contracts\NotificationType;
use KirchDev\NotificationDelivery\Notifications\TypedNotification;
use KirchDev\NotificationDelivery\Support\PayloadData;

final class MemberInvited extends TypedNotification
{
    public function __construct(private readonly string $organisation) {}

    public function type(): NotificationType
    {
        return OrganisationNotification::MemberInvited;
    }

    public function payload(object $notifiable): PayloadData
    {
        return new PayloadData('notifications.member_invited', [
            'organisation' => $this->organisation,
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = $this->payload($notifiable);

        return (new MailMessage)->line(__($message->name, $message->payload));
    }
}
```

## The channels, and the one that surprises people

| Channel | Does                                                               | User-configurable |
| :------ | :----------------------------------------------------------------- | :---------------- |
| `inbox` | Writes the row **and** fires `NotificationBroadcasted`. The truth. | never             |
| `live`  | The toast in an open tab — sets `announce` on the payload.         | per type          |
| `mail`  | Laravel's own mail channel.                                        | per type          |

`live` is **not** a second broadcast. The one event carries both the data sync (counter and list,
which must always run or the bell shows stale numbers until the next reload) and the interruption;
only the second is something anybody would want to switch off. So `InboxChannel` fires the event
unconditionally and `live` decides only whether `announce: true` sits on the payload — the frontend
shows the toast exactly then.

For the same reason `live` is **not quietable**: the tab being open is the whole point. Push, its
sibling that interrupts through the OS, is.

## Adding a channel

Implement `KirchDev\NotificationDelivery\Contracts\Channel` on your own string-backed enum and
list it in `notification-delivery.channels.enums`. For example, a `PushChannel::Web` case with
the key `web_push` needs five methods.

- `laravelChannel()` returns `\NotificationChannels\WebPush\WebPushChannel::class`.
- `isAvailableFor($notifiable)` checks whether the recipient has a push subscription.
- `userConfigurable()` controls whether the recipient can change the setting.
- `isQuietable()` determines whether the suppression policy applies.
- `sortOrder()` sets the column position on the settings page.

`isAvailableFor()` earns its place on the interface rather than being a push special case: Laravel
silently skips a channel when `routeNotificationFor()` returns nothing, which is fine for delivery
and wrong for a settings page — it would otherwise show a Telegram switch to somebody who never
stored a Telegram id.

**This package does not build push.** `laravel-notification-channels/webpush` already ships the
channel, the subscription table, a `HasPushSubscriptions` trait, VAPID key generation
(`php artisan webpush:vapid`) and the cleanup of expired endpoints; `…/fcm` and `…/apn` cover native
push. There is deliberately no subscription table here — that belongs to whichever push package you
choose.

## Preferences: three tiers, sparse storage

```
1. row for (notifiable, type, channel)      → wins
2. row for (notifiable, group:…, channel)   → otherwise
3. definition()->default / ->always         → otherwise
```

**The application decides which tier its UI offers.** Group-level is enough to start with — thirty
individual switches are not a settings page anyone reads — and refining later costs a UI row and no
migration, because the `type` column already carries either key.

A preference is a `ChannelPreference`, and what a channel accepts follows from `isQuietable()`:

| Channel       | Accepts                     |
| :------------ | :-------------------------- |
| quietable     | `Off`, `WhenAway`, `Always` |
| not quietable | `Off`, `On`                 |

`Always` skips gate 4 — "always email me about this, even while I'm online". Anything else throws
`InvalidArgumentException`; render the choices from the listing row's `quietable` (or
`ChannelPreference::acceptedBy()`). The row stores `enabled` plus a nullable `bypass_suppression`,
and they resolve **together**: a type row saying `WhenAway` beats a group row saying `Always`
completely.

### Test invitation delivery

Use a persisted `$user` with a mail address. Set Laravel's mailer to `array` and fake
`NotificationBroadcasted` so the test stays local. In the same namespace as the examples above,
try `$choice = ChannelPreference::WhenAway` with a `SuppressionPolicy` that returns
`SuppressionDecision::drop()`. Repeat with `ChannelPreference::Always` to see mail go through.

In the application, call `execute()` only when the recipient changes a setting. Sending an
invitation reads the saved choice.

```php
use Illuminate\Support\Facades\Notification;
use KirchDev\NotificationDelivery\Actions\UpdateNotificationPreference;
use KirchDev\NotificationDelivery\Enums\ChannelPreference;
use KirchDev\NotificationDelivery\Enums\CoreChannel;

/** @var object $user */
/** @var ChannelPreference $choice */
app(UpdateNotificationPreference::class)->execute(
    $user, OrganisationNotification::MemberInvited, CoreChannel::Mail, $choice,
);

Notification::send($user, new MemberInvited('Acme'));
```

For the invitation above, `WhenAway` follows the policy. `Always` and `Off` skip it.
The locked inbox stores one row and `live` sets `announce` on its broadcast in every case.

| Mail route | Mail choice | Policy if asked | Selected channels       |
| :--------- | :---------- | :-------------- | :---------------------- |
| yes        | `WhenAway`  | `send()`        | `inbox`, `live`, `mail` |
| yes        | `WhenAway`  | `drop()`        | `inbox`, `live`         |
| yes        | `Always`    | `drop()`        | `inbox`, `live`, `mail` |
| yes        | `Off`       | `send()`        | `inbox`, `live`         |
| no         | `Always`    | `send()`        | `inbox`, `live`         |

`Always` bypasses suppression. Availability still comes first, so it requires a mail route.

`ListNotificationPreferences` rows carry `preference` (`off` / `on` / `when_away` / `always`),
`locked`, `configurable`, `quietable` and `source`.

Pass `null` to `UpdateNotificationPreference` to delete the row and fall back to the next tier.
An explicit `Off` keeps the channel off even when the default changes.

## Gate 4: when to hold a mail back

Bind your own `SuppressionPolicy`. The default is `NeverSuppress`; installing
`kirchdev/laravel-device-sessions` upgrades it to `DeviceSessionSuppression`, which holds a
quietable channel back while a device was seen recently.

`SuppressionPolicy::decide()` returns `SuppressionDecision::send()` for immediate delivery
or `SuppressionDecision::drop()` to skip this channel. The gate chain already handles
`ChannelPreference::Always`, so the policy only sees quietable channels subject to suppression.

A policy that defers returns `SuppressionDecision::defer($seconds)`. The channel then leaves `via()`
and `DeliverDeferredNotification` re-checks when the delay expires, delivering through `sendNow()`
with an explicit channel list so no second inbox row appears. It does **not** ask the policy again:
the hold was the policy's verdict, so the job runs gates 1–3 and `if_unread` only — unread is
delivered, read is discarded, a channel switched off meanwhile is discarded. A policy cannot drop or
re-defer a channel it already held.

## Recipients and translation

- Use a persisted model for the inbox. The recipient is a morph, so an invitation can have
  its own model. An on-demand mail address alone has no key for an inbox row.
- There is deliberately **no tenant column**. Filtering an inbox by the active tenant produces a
  bell that hides things depending on where the reader is standing. Put the tenant in the payload,
  where the message text needs it anyway.
- **Translation runs on two tracks**, unavoidably: the inbox translates in the frontend so a
  language switch takes effect without a reload, mail translates server-side in the recipient's
  locale. Same key both sides — and write the test that asserts every type has an entry on both,
  because without it drift is certain and only the recipient notices.

## Testing

- Drive `Notification::send()`, not the channel: what a test of `InboxChannel::send()` alone proves
  is that the class works, not that the gate chain named it.
- Assert `announce` on the broadcast rather than on the presence of the event — a recipient who
  switched `live` off still gets the event, and a test that asserts otherwise pins the wrong
  behaviour.
- Give the test recipient `RoutesNotifications` + `HasNotificationDelivery`, never `Notifiable`.
- Pin the `SuppressionPolicy` in your test environment. With device-sessions installed the default
  binding reads `user_devices`, and a suite that did not create that table fails somewhere far from
  the cause.
- `keys.notifiable_morph_key_type` has to match the recipients in the test schema too; a mismatch
  shows up at migrate time, not at assert time.
