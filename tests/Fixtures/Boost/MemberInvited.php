<?php

declare(strict_types=1);

namespace KirchDev\NotificationDelivery\Tests\Fixtures\Boost;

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
