<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use Illuminate\Validation\Rule;

/**
 * Address, phone and e-mail. "site" uses the contact details saved in the
 * footer design, so they are kept in one place.
 */
class ContactDetailsBlock extends BlockType
{
    public const SOURCES = ['site', 'custom'];

    public function type(): string
    {
        return 'contact_details';
    }

    public function name(): string
    {
        return 'Contact details';
    }

    public function description(): string
    {
        return 'Address, phone and e-mail, from the footer or entered here, with an optional map link.';
    }

    public function icon(): string
    {
        return 'heroicon-o-map-pin';
    }

    public function controls(): array
    {
        return ['anchor', 'alignment', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['heading' => null, 'intro' => null, 'source' => 'site', 'email' => null, 'phone' => null, 'address' => null, 'map_url' => null];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:500'],
            'source' => ['required', Rule::in(self::SOURCES)],
            'email' => ['nullable', 'string', 'email:rfc', 'max:254'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\-\s]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'map_url' => ['nullable', 'string', 'max:2048', 'url:https'],
        ];
    }

    public function validateData(array $data): array
    {
        if (($data['source'] ?? null) === 'custom' && blank($data['email'] ?? null) && blank($data['phone'] ?? null) && blank($data['address'] ?? null)) {
            return ['email' => 'Add an e-mail address, phone number or address.'];
        }

        return [];
    }

    public function plainText(array $data): string
    {
        return trim(implode(' ', array_filter([$data['heading'] ?? null, $data['intro'] ?? null, $data['address'] ?? null])));
    }
}
