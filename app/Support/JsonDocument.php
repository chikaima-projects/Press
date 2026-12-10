<?php

namespace App\Support;

/**
 * Comparing documents stored in JSON columns. MySQL's JSON type gives
 * object keys back in its own order, so two equal documents can differ
 * in key order; lists keep their order, which does matter.
 */
final class JsonDocument
{
    /**
     * @param  array<array-key, mixed>  $a
     * @param  array<array-key, mixed>  $b
     */
    public static function same(array $a, array $b): bool
    {
        return self::normalise($a) === self::normalise($b);
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    public static function normalise(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn (mixed $item) => is_array($item) ? self::normalise($item) : $item, $value);
    }
}
