<?php

namespace App\Exceptions;

use InvalidArgumentException;

/**
 * A channel or provider name that has no class configured for it.
 *
 * This is the caller's mistake, not the server's, so bootstrap/app.php renders
 * it as a 422 instead of letting it fall through to a 500.
 *
 * It extends InvalidArgumentException so the failure still reads as a bad
 * argument to anyone calling the resolver directly.
 */
class UnknownNotificationTarget extends InvalidArgumentException
{
}
