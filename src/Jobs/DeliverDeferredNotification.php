<?php

declare(strict_types=1);

namespace KirchDev\NotificationDelivery\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue as QueueAttribute;
use Illuminate\Queue\Attributes\ReadsQueueAttributes;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Queue\Concerns\ResolvesQueueRoutes;
use KirchDev\NotificationDelivery\Contracts\Channel;
use KirchDev\NotificationDelivery\NotificationDelivery;
use KirchDev\NotificationDelivery\Notifications\TypedNotification;
use KirchDev\NotificationDelivery\Support\DeliveryResolver;
use Throwable;

/**
 * One channel the SuppressionPolicy asked to hold back, delivered — or discarded — when its
 * delay expires.
 *
 * The `if_unread` rule lives here, and it is what makes "inbox always, live when online,
 * otherwise mail" fall out of the gates with no escalation logic anywhere: whoever saw the toast
 * has read the notification by now, and whoever was away has not.
 *
 * The SuppressionPolicy is not consulted a second time: the hold was its verdict. When the delay
 * expires an unread notification is delivered and a read one is discarded, and only gates 1–3 —
 * a channel that became unavailable, or one the recipient switched off meanwhile — can still
 * turn it down.
 *
 * It sends through sendNow() with an explicit channel list rather than re-sending the
 * notification, because re-running via() would write a second inbox row for something that was
 * already delivered.
 *
 * It is queued the way Laravel would have queued this channel: the notification's connection,
 * queue, encryption, tries, timeout, backoff and job middleware apply here too. Holding a mail
 * back must not move it off the queue its class asked for, nor write a payload in the clear that
 * the class marked ShouldBeEncrypted. Its retryUntil() is the exception: Laravel reads that
 * deadline when the job is pushed, so a hold longer than it would expire the job unattempted.
 */
class DeliverDeferredNotification implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use ReadsQueueAttributes;
    use ResolvesQueueRoutes;
    use SerializesModels;

    /**
     * Drivers that run a job at once whatever its delay, which would turn a hold into a send.
     */
    private const DRIVERS_WITHOUT_DELAY = ['sync', 'deferred', 'background'];

    /**
     * @var int|null
     */
    public $tries;

    /**
     * @var int|null
     */
    public $timeout;

    /**
     * @var int|null
     */
    public $maxExceptions;

    /**
     * @var bool
     */
    public $deleteWhenMissingModels = false;

    /**
     * @var bool
     */
    public $failOnTimeout = false;

    /**
     * @var bool
     */
    public $countCrashesAsExceptions = false;

    /**
     * @var bool
     */
    public $shouldBeEncrypted = false;

    public function __construct(
        public readonly object $notifiable,
        public readonly TypedNotification $notification,
        public readonly Channel $channel,
    ) {
        $this->adoptQueueOptions();
        $this->adoptQueueRoute();
        $this->adoptMiddleware();
    }

    public function handle(DeliveryResolver $resolver): void
    {
        if ($this->wasRead()) {
            return;
        }

        $decision = $resolver->decideChannel($this->notifiable, $this->notification->type(), $this->channel);

        // Gates 1–3 only: the policy already spent its say on the hold, so the only verdicts left
        // are "still unavailable" and "switched off in the meantime".
        if (! $decision->isSend()) {
            return;
        }

        NotificationFacade::sendNow($this->notifiable, $this->notification, [$this->channel->laravelChannel()]);
    }

    /**
     * The notification's own backoff, as SendQueuedNotifications resolves it.
     */
    public function backoff(): mixed
    {
        return $this->asQueuedSend()->backoff();
    }

    /**
     * A notification that wants to hear about a failed send hears about a deferred one as well.
     */
    public function failed(?Throwable $exception): void
    {
        $this->asQueuedSend()->failed($exception);
    }

    /**
     * Let the framework's own job read the notification, so every attribute, property and
     * contract it understands is understood here, in whichever version is installed.
     */
    private function adoptQueueOptions(): void
    {
        $send = $this->asQueuedSend();

        $this->tries = $send->tries;
        $this->timeout = $send->timeout;
        $this->maxExceptions = $send->maxExceptions;
        $this->afterCommit = $send->afterCommit;
        $this->shouldBeEncrypted = $send->shouldBeEncrypted;
        $this->deleteWhenMissingModels = $send->deleteWhenMissingModels;

        // Both arrived during Laravel 13, so an older 13.x has no such property.
        $options = get_object_vars($send);
        $this->failOnTimeout = $options['failOnTimeout'] ?? false;
        $this->countCrashesAsExceptions = $options['countCrashesAsExceptions'] ?? false;
    }

    /**
     * Connection and queue in NotificationSender's order: per channel first, then the
     * notification itself, then its queue route. A route for this job outranks the latter.
     */
    private function adoptQueueRoute(): void
    {
        $channel = $this->channel->laravelChannel();

        $connection = $this->perChannel('viaConnections', $channel)
            ?? $this->getAttributeValue($this->notification, Connection::class, 'connection')
            ?? $this->resolveConnectionFromQueueRoute($this)
            ?? $this->resolveConnectionFromQueueRoute($this->notification);

        $queue = $this->perChannel('viaQueues', $channel)
            ?? $this->getAttributeValue($this->notification, QueueAttribute::class, 'queue')
            ?? $this->resolveQueueFromQueueRoute($this)
            ?? $this->resolveQueueFromQueueRoute($this->notification);

        $this->onConnection($connection)->onQueue($queue);

        if (in_array(config("queue.connections.{$this->connection}.driver"), self::DRIVERS_WITHOUT_DELAY, true)) {
            $this->onConnection(null);
        }
    }

    private function adoptMiddleware(): void
    {
        $middleware = $this->notification->middleware ?? [];

        if (method_exists($this->notification, 'middleware')) {
            $middleware = [
                ...$this->notification->middleware($this->notifiable, $this->channel->laravelChannel()),
                ...$middleware,
            ];
        }

        $this->through($middleware);
    }

    private function perChannel(string $method, string $channel): mixed
    {
        return method_exists($this->notification, $method)
            ? $this->notification->{$method}()[$channel] ?? null
            : null;
    }

    private function asQueuedSend(): SendQueuedNotifications
    {
        return new SendQueuedNotifications(
            collect([$this->notifiable]),
            $this->notification,
            [$this->channel->laravelChannel()],
        );
    }

    /**
     * Whether the recipient has already read this notification.
     *
     * Read against the newest stored row for this (notifiable, type): the row this delivery
     * created, unless a second notification of the same type arrived in the meantime — in which
     * case reading that one is just as good an answer to "did they see it".
     *
     * A type that does not write to the inbox has no row, and no row is not read.
     */
    private function wasRead(): bool
    {
        $key = NotificationDelivery::morphKeyFor($this->notifiable);

        if ($key === null) {
            return false;
        }

        $latest = NotificationDelivery::notificationModel()::query()
            ->forNotifiable($this->notifiable)
            ->where('type', NotificationDelivery::typeKey($this->notification->type()))
            ->latest('id')
            ->first();

        return $latest !== null && $latest->isRead();
    }
}
