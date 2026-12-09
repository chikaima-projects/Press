<?php

namespace App\Services\Updates;

use RuntimeException;

/**
 * A command in the update did not exit cleanly.
 */
class UpdateStepFailed extends RuntimeException {}
