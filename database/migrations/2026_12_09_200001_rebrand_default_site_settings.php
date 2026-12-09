<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Renames the product from Chikaima Press to Chikaima Press. Site settings that
 * still hold the old starter defaults are replaced with the new ones; any
 * value an administrator has changed is left alone.
 */
return new class extends Migration
{
    /**
     * key => [old default, new default]
     */
    private const DEFAULTS = [
        'site.name' => ['Chikaima Press', 'Chikaima Press'],
        'site.url' => ['saasphp.com', 'press.chikaima.com'],
        'site.description' => [
            'Chikaima Press is a powerful SaaS application framework.',
            'Chikaima Press is a flexible website platform for businesses, portfolios, products and personal sites.',
        ],
    ];

    public function up(): void
    {
        $this->swap(fn (array $pair): array => $pair);
    }

    public function down(): void
    {
        $this->swap(fn (array $pair): array => array_reverse($pair));
    }

    /**
     * @param  callable(array{0: string, 1: string}): array{0: string, 1: string}  $direction
     */
    private function swap(callable $direction): void
    {
        foreach (self::DEFAULTS as $key => $pair) {
            [$from, $to] = $direction($pair);

            $row = DB::table('settings')->where('key', $key)->first(['id', 'value']);

            if ($row !== null && $this->decrypt($row->value) === $from) {
                DB::table('settings')->where('id', $row->id)->update([
                    'value' => Crypt::encryptString($to),
                    'updated_at' => now(),
                ]);
            }

            cache()->forget("setting.{$key}");
        }
    }

    private function decrypt(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return null;
        }
    }
};
