<?php

declare(strict_types=1);

namespace KirchDev\NotificationDelivery\Concerns;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * The private channel every package event goes out on, shared so a delivery and a read can
 * never end up on different channels for the same recipient.
 *
 * The using class carries the recipient as a public `$notifiable` property.
 */
trait BroadcastsToNotifiable
{
    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return array_map(
            static fn (string $name): Channel => new PrivateChannel($name),
            $this->channelNames(),
        );
    }

    /**
     * Laravel's own convention, so an application already broadcasting notifications keeps its
     * channel authorisation: `App.Models.User.1`, or whatever the notifiable answers from
     * receivesBroadcastNotificationsOn(), which may name several.
     *
     * @return list<string>
     */
    private function channelNames(): array
    {
        $notifiable = $this->notifiable;

        if (method_exists($notifiable, 'receivesBroadcastNotificationsOn')) {
            return array_map(strval(...), array_values(Arr::wrap($notifiable->receivesBroadcastNotificationsOn())));
        }

        $key = $notifiable instanceof Model ? $notifiable->getKey() : null;

        return [str_replace('\\', '.', $notifiable::class).'.'.(is_scalar($key) ? $key : '')];
    }
}
