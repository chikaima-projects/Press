<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Renames the product from Chikaima Press to Press by C (short name CPress
 * is unchanged). Like the earlier rebrand, only settings that still hold a
 * starter default are changed; anything an administrator typed is kept.
 */
return new class extends Migration
{
    /**
     * key => [[old defaults...], new default]
     */
    private const DEFAULTS = [
        'site.name' => [['Chikaima Press', 'SaaS PHP'], 'Press by C'],
        'site.description' => [
            [
                'Chikaima Press is a flexible website platform for businesses, portfolios, products and personal sites.',
                'Chikaima Press is a self-hosted publishing platform for websites and blogs.',
                'SaaS PHP is a powerful SaaS application framework.',
            ],
            'Press by C is a flexible website platform for businesses, portfolios, products and personal sites.',
        ],
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $key => [$old, $new]) {
            $this->replace($key, $old, $new);
        }
    }

    public function down(): void
    {
        foreach (self::DEFAULTS as $key => [$old, $new]) {
            $this->replace($key, [$new], $old[0]);
        }
    }

    /**
     * @param  list<string>  $from
     */
    private function replace(string $key, array $from, string $to): void
    {
        $row = DB::table('settings')->where('key', $key)->first(['id', 'value']);

        if ($row !== null && in_array($this->decrypt($row->value), $from, true)) {
            DB::table('settings')->where('id', $row->id)->update([
                'value' => Crypt::encryptString($to),
                'updated_at' => now(),
            ]);
        }

        cache()->forget("setting.{$key}");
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
