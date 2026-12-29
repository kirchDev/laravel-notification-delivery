<?php

declare(strict_types=1);

use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use KirchDev\NotificationDelivery\Enums\CoreChannel;
use KirchDev\NotificationDelivery\Jobs\DeliverDeferredNotification;
use KirchDev\NotificationDelivery\Tests\Fixtures\Notification\TestNotificationType;
use KirchDev\NotificationDelivery\Tests\Fixtures\QueueConfiguredNotification;
use KirchDev\NotificationDelivery\Tests\Fixtures\TestNotification;

function deferredJob(?TestNotification $notification = null, CoreChannel $channel = CoreChannel::Mail): DeliverDeferredNotification
{
    return new DeliverDeferredNotification(
        makeUser(),
        $notification ?? new QueueConfiguredNotification(TestNotificationType::Invited),
        $channel,
    );
}

it('queues a held-back channel the way its notification asked to be queued', function () {
    $job = deferredJob();

    expect($job->connection)->toBe('redis')
        ->and($job->queue)->toBe('mails')
        ->and($job->tries)->toBe(5)
        ->and($job->timeout)->toBe(30)
        ->and($job->deleteWhenMissingModels)->toBeTrue()
        ->and($job->shouldBeEncrypted)->toBeTrue()
        ->and($job->backoff())->toBe([10, 60])
        ->and($job->middleware)->toEqual([new RateLimited('mail')]);
});

it('falls back to the notification queue for a channel viaQueues() does not name', function () {
    expect(deferredJob(channel: CoreChannel::Live)->queue)->toBe('notifications');
});

it('leaves the queue defaults alone for a notification that says nothing', function () {
    $job = deferredJob(notificationOf());

    expect($job->connection)->toBeNull()
        ->and($job->queue)->toBeNull()
        ->and($job->tries)->toBeNull()
        ->and($job->backoff())->toBeNull()
        ->and($job->shouldBeEncrypted)->toBeFalse()
        ->and($job->deleteWhenMissingModels)->toBeFalse()
        ->and($job->middleware)->toBe([]);
});

it('follows the queue route of the notification, unless the job has its own', function () {
    Queue::route(TestNotification::class, 'routed', 'redis');

    expect(deferredJob(notificationOf()))->queue->toBe('routed')->connection->toBe('redis');

    Queue::route(DeliverDeferredNotification::class, 'deferred-mail', 'database');

    expect(deferredJob(notificationOf()))->queue->toBe('deferred-mail')->connection->toBe('database');
});

it('never moves a hold onto a connection that cannot delay', function () {
    $notification = new class(TestNotificationType::Invited) extends TestNotification
    {
        /** @return array<string, string> */
        public function viaConnections(): array
        {
            return ['mail' => 'sync'];
        }
    };

    // The sync driver ignores the delay, so the hold would be a send.
    expect(deferredJob($notification)->connection)->toBeNull();
});

it('writes no readable payload for a notification that must be encrypted', function () {
    Schema::create('jobs', function ($table): void {
        $table->id();
        $table->string('queue');
        $table->longText('payload');
        $table->unsignedTinyInteger('attempts');
        $table->unsignedInteger('reserved_at')->nullable();
        $table->unsignedInteger('available_at');
        $table->unsignedInteger('created_at');
    });
    config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

    $payloadOf = function (TestNotification $notification): string {
        Queue::connection('database')->push(deferredJob($notification));

        return (string) DB::table('jobs')->latest('id')->value('payload');
    };

    expect($payloadOf(notificationOf(TestNotificationType::Invited, ['organisation' => 'Acme'])))->toContain('Acme')
        ->and($payloadOf(new QueueConfiguredNotification(TestNotificationType::Invited, ['organisation' => 'Acme'])))
        ->not->toContain('Acme');
});

it('tells the notification when its deferred delivery failed', function () {
    $exception = new RuntimeException('smtp down');

    deferredJob()->failed($exception);

    expect(QueueConfiguredNotification::$failure)->toBe($exception);
});
