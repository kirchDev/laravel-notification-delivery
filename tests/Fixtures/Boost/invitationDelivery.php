<?php

declare(strict_types=1);

namespace KirchDev\NotificationDelivery\Tests\Fixtures\Boost;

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
