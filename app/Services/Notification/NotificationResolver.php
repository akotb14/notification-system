<?php

namespace App\Services\Notification;

use App\Exceptions\UnknownNotificationTarget;
use InvalidArgumentException;

class NotificationResolver
{
    /**
     * Resolve a configured class name into an instance of the given interface.
     *
     * @template T of object
     *
     * @param  class-string<T>  $interface
     * @return T
     */
    public function resolve(string $type, ?string $name, string $interface): object
    {
        $key = "notifications.{$type}.{$name}";
        $class = config($key);

        if (! $class) {
            throw new UnknownNotificationTarget("Nothing is configured at [{$key}].");
        }

        $instance = app($class);

        // A configured class that does not implement the interface is a
        // misconfiguration, so this one stays a 500.
        if (! $instance instanceof $interface) {
            throw new InvalidArgumentException(
                "Class [{$class}] must implement [{$interface}]."
            );
        }

        return $instance;
    }
}
