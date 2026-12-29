<?php

declare(strict_types=1);

namespace KirchDev\NotificationDelivery\Tests\Fixtures;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Middleware\RateLimited;
use Throwable;

/**
 * A notification that says how it wants to be queued, in the ways Laravel lets it.
 */
#[Connection('redis')]
#[Queue('notifications')]
#[Tries(5)]
#[Timeout(30)]
#[DeleteWhenMissingModels]
class QueueConfiguredNotification extends TestNotification implements ShouldBeEncrypted
{
    public static ?Throwable $failure = null;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60];

    /**
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return ['mail' => 'mails'];
    }

    /**
     * @return list<object>
     */
    public function middleware(object $notifiable, string $channel): array
    {
        return [new RateLimited($channel)];
    }

    public function failed(?Throwable $exception): void
    {
        self::$failure = $exception;
    }
}
