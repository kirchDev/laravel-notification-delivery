# Laravel Notification Delivery

`kirchdev/laravel-notification-delivery` adds stored notifications with read state and per-recipient
channel preferences. `TypedNotification::via()` runs the gate chain to choose channels. Configure
the package in `config/notification-delivery.php`.

Use `notification-delivery-development` for typed notifications, inboxes, channel preferences
and suppression policies. Keep Laravel's `Notification::send()` as the entry point.

For “Send Laravel's built-in password reset email”, use Laravel directly.
A plain Laravel notification keeps its own `via()` and bypasses the package's gate chain.

## Setup order (do not reorder)
- Publish the config first: `{{ $assist->artisanCommand('vendor:publish --tag=notification-delivery-config') }}`.
- Set `notification-delivery.keys.*` (`id` / `uuid` / `ulid`) and `table_names.*` **before**
  migrating — the migrations read the config at run time, and `keys.notifiable_morph_key_type` must
  match the key type of the models you notify or the morph key will not line up.
- The package ships migrations but never loads them. Publish them once, then migrate:
  `{{ $assist->artisanCommand('vendor:publish --tag=notification-delivery-migrations') }}` and
  `{{ $assist->artisanCommand('migrate') }}`.
- **Replace `Notifiable` on the recipient**, do not add to it. `Illuminate\Notifications\Notifiable`
  is `RoutesNotifications` **plus** `HasDatabaseNotifications`, and the latter defines
  `notifications()` against Laravel's own table, which this package never writes. Left in place it
  is either a trait method collision or a relation that silently always comes back empty. Use
  `Illuminate\Notifications\RoutesNotifications` together with
  `KirchDev\NotificationDelivery\Concerns\HasNotificationDelivery`.
- Declare the application's notification type enums in `notification-delivery.discovery.types` and
  any own channel enums in `notification-delivery.channels.enums`. Sending needs neither list; a
  settings page cannot be rendered without them.

## Declaring a notification
- A **type is an enum case with a stable string key**, never a class name. Laravel's database
  channel stores the fully-qualified class, and a class that moves leaves historical rows pointing
  nowhere.
- The enum implements `KirchDev\NotificationDelivery\Contracts\NotificationType`: a **static**
  `group()` (the group belongs to the enum, not the case) and a per-case `definition()`. Write
  `definition()` as one `match ($this)` so the parts cannot drift and a missing case throws
  `UnhandledMatchError` instead of quietly yielding no channels.
- The notification itself extends
  `KirchDev\NotificationDelivery\Notifications\TypedNotification` and implements `type()` and
  `payload()`. Do not override `via()` — that is the gate chain's method.
- `payload()` returns a translation key and its arguments, never a rendered string: the inbox
  translates in the frontend so a language switch takes effect without a reload, while mail
  translates server-side in the recipient's locale.

## The gate chain
Per notification and channel, in order; each gate can stop the chain.

1. Does the type know this channel, and can this notifiable resolve it?
2. Is the channel locked? Then send, skipping gates 3 and 4.
3. Has the recipient switched it off? **No row means undecided, not off** — it falls back to the
   type's default, which is what lets a new type ship without a backfill.
4. Does the `SuppressionPolicy` say this is a bad moment? Only channels whose `isQuietable()` is
   true are asked, and never one whose resolved preference is `ChannelPreference::Always`.

`via()` cannot wait: it is evaluated once, synchronously. A policy that defers therefore drops the
channel from `via()` and schedules `DeliverDeferredNotification` instead, which re-checks gates 1–3
when the delay expires — not the policy again — and delivers if the notification is still unread. The
job takes its queue settings from the notification, so declare them there as for any queued Laravel
notification: `viaQueues()`, `#[Queue]`, `#[Tries]`, `ShouldBeEncrypted`, `middleware()`. Only
`retryUntil()` is ignored.

## Invitation example
In the `notification-delivery-development` skill, `MemberInvited` extends `TypedNotification`.
Its type `OrganisationNotification::MemberInvited` locks `inbox` and enables `live` and `mail`
by default. Use `UpdateNotificationPreference` to change the recipient's mail choice.
For a persisted recipient, `Notification::send($user, new MemberInvited('Acme'))`
stores one inbox row. The `live` channel sets `announce` on the same broadcast. Only `WhenAway`
consults the policy for mail.

| Mail route | Mail choice | Policy if asked | Selected channels       |
| :--------- | :---------- | :-------------- | :---------------------- |
| yes        | `WhenAway`  | `send()`        | `inbox`, `live`, `mail` |
| yes        | `WhenAway`  | `drop()`        | `inbox`, `live`         |
| yes        | `Always`    | `drop()`        | `inbox`, `live`, `mail` |
| yes        | `Off`       | `send()`        | `inbox`, `live`         |
| no         | `Always`    | `send()`        | `inbox`, `live`         |

`Always` bypasses suppression. Availability still comes first, so it requires a mail route.

## Managing the inbox
- The package ships **no routes and no controllers**. Every operation is a plain action under
  `KirchDev\NotificationDelivery\Actions`, all with `execute(...)`: `ListNotifications`,
  `CountUnreadNotifications`, `MarkNotificationAsRead`, `MarkAllNotificationsAsRead`,
  `ListNotificationPreferences`, `UpdateNotificationPreference`.
- Every action takes the recipient first and scopes to their rows, so an id coming from a request
  cannot reach somebody else's notification.
- `UpdateNotificationPreference` takes a `KirchDev\NotificationDelivery\Enums\ChannelPreference`: a
  quietable channel accepts `Off`, `WhenAway` or `Always` (skips the `SuppressionPolicy`), any other
  channel `Off` or `On`; anything else throws `InvalidArgumentException`. Offer the options from
  `ChannelPreference::acceptedBy($channel)` or the listing row's `quietable`, never hard-coded.
- Pass `null` to **clear** a preference. Clearing a type row restores the group preference, if any,
  then the type default. Pass `Off` to keep the channel off.
- `ListNotificationPreferences` rows carry `preference` (`off` / `on` / `when_away` / `always`) and
  `quietable` — there is no `enabled` key.
- A preference resolves **row-wise**: the one row that says whether a channel is on also says whether
  it bypasses suppression. A type row set to `WhenAway` puts mail back under the policy even when its
  group row says `Always`.
- Stored notifications are removed by `notification-delivery:prune`, which ships **unscheduled**
  and, by default, **never deletes anything** — both retention windows start at `null`.

## Extending it
- Resolve the models through `config('notification-delivery.models.*')`. Never `new`, `::query()`
  or `::find()` on `KirchDev\NotificationDelivery\Models\*`: an application without a morph map
  stores the class it resolved, so a row written through the packaged class names a different class
  than every row beside it and quietly stops matching.
- **Add a channel with your own enum**, never by editing `CoreChannel` — that is what the `Channel`
  interface is for. Point `laravelChannel()` at the third-party channel class and let
  `isAvailableFor()` answer whether this recipient has a device, a phone number or an address.
- **This package does not build push.** `laravel-notification-channels/webpush` already ships the
  channel, the subscription table, the trait, VAPID key generation and the endpoint cleanup;
  `…/fcm` and `…/apn` cover native push. Wire one in with an enum.
- Bind your own `KirchDev\NotificationDelivery\Contracts\SuppressionPolicy` for gate 4. The default
  is `NeverSuppress`, upgraded to the presence-aware `DeviceSessionSuppression` when
  `kirchdev/laravel-device-sessions` is installed. Do not extend the shipped classes.
- Listen for `KirchDev\NotificationDelivery\Events\NotificationBroadcasted` rather than reaching
  into the channel. One event carries both the data sync and, via `announce`, the interruption.
- Listen for `KirchDev\NotificationDelivery\Events\NotificationRead` to keep other open tabs'
  badges current. It carries `publicId` (null after a mark-all) and the new `unreadCount`, and is
  fired only by `MarkNotificationAsRead` and `MarkAllNotificationsAsRead` when a row moved. Mark
  notifications read through those actions, never `DeliveredNotification::markAsRead()`, which
  fires nothing.
