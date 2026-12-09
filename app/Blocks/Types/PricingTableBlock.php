<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use Illuminate\Validation\Rule;

/**
 * Subscription plans with their current prices, read from the billing
 * plans when the page is shown; prices are never copied into content.
 * Hidden while billing is turned off.
 */
class PricingTableBlock extends BlockType
{
    public function type(): string
    {
        return 'pricing_table';
    }

    public function name(): string
    {
        return 'Pricing table';
    }

    public function description(): string
    {
        return 'Your subscription plans and prices, kept in step with Billing.';
    }

    public function icon(): string
    {
        return 'heroicon-o-currency-dollar';
    }

    public function controls(): array
    {
        return ['anchor', 'alignment', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['heading' => null, 'intro' => null, 'plan_ids' => [], 'interval' => 'monthly', 'show_features' => true];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:500'],
            'plan_ids' => ['nullable', 'array', 'list', 'max:6'],
            'plan_ids.*' => ['integer', 'min:1', 'distinct'],
            'interval' => ['required', Rule::in(['monthly', 'annually'])],
            'show_features' => ['boolean'],
        ];
    }

    public function plainText(array $data): string
    {
        return trim(($data['heading'] ?? '').' '.($data['intro'] ?? ''));
    }
}
