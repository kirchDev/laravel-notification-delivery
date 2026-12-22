---
title: 'laravel-notification-delivery documentation'
description: 'How the delivery layer is put together, and how a consuming application builds on it.'
icon: 'lucide:book-open-text'
navigation: false
---

This package adds three things to Laravel's notifications: persistence with read state, per-recipient channel preferences, and a gate chain that decides delivery before `via()` runs. These pages cover the parts a reader cannot recover from the source — how the pieces relate, and why they are shaped the way they are.

## Get started

In a Laravel 13 application with PHP 8.4 or newer, publish the config first and set `notification-delivery.keys.*` and `table_names.*` before migrating. The migrations read the config at run time, and `keys.notifiable_morph_key_type` must match the key type of the models you notify.

```bash
composer require kirchdev/laravel-notification-delivery
php artisan vendor:publish --tag=notification-delivery-config
php artisan vendor:publish --tag=notification-delivery-migrations
php artisan migrate
```

The package registers its service provider automatically but never loads its migrations, so they stay in your repository. On every recipient, replace Laravel's `Notifiable` with `RoutesNotifications` and `HasNotificationDelivery`: `Notifiable` adds a `notifications()` relation against Laravel's own table, which this package never writes.

```php
use Illuminate\Notifications\RoutesNotifications;
use KirchDev\NotificationDelivery\Concerns\HasNotificationDelivery;

class User extends Authenticatable
{
    use HasNotificationDelivery;
    use RoutesNotifications;
}
```

Every configuration key is documented inline in [`config/notification-delivery.php`](https://github.com/kirchDev/laravel-notification-delivery/blob/main/config/notification-delivery.php). Consuming applications that run Laravel Boost get the same material through `resources/boost/`.

## Sections

::page-cards{path="/concepts"}
::

::page-cards{path="/guides"}
::

::page-cards{path="/contributing"}
::
