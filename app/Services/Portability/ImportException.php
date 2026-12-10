<?php

namespace App\Services\Portability;

use RuntimeException;

/**
 * The file is not an export this version can read. Nothing was imported.
 */
final class ImportException extends RuntimeException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct($errors[0] ?? 'The file could not be imported.');
    }
}
