<?php

declare(strict_types=1);

namespace KirchDev\NotificationDelivery\Tests\Fixtures\Boost;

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
