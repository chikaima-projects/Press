<?php

namespace App\Services\Content\Exceptions;

use RuntimeException;

/**
 * Someone else changed the content since it was loaded. The caller should
 * reload the latest draft instead of overwriting it.
 */
class ContentConflictException extends RuntimeException
{
    public static function forStaleVersion(): self
    {
        return new self('This content was changed by someone else since you opened it. Reload it to see the latest version before saving.');
    }
}
