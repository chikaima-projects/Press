<?php

namespace App\Services\Portability;

use RuntimeException;

/**
 * Thrown inside the import transaction to undo it: for a dry run, or when
 * any item failed validation.
 *
 * @internal
 */
final class ImportRolledBack extends RuntimeException {}
