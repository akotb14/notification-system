<?php

namespace App\Services\Notification;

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
            throw new InvalidArgumentException("Nothing is configured at [{$key}].");
        }

        $instance = app($class);

        if (! $instance instanceof $interface) {
            throw new InvalidArgumentException(
                "Class [{$class}] must implement [{$interface}]."
            );
        }

        return $instance;
    }
}
