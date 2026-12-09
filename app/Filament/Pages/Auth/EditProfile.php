<?php

namespace App\Filament\Pages\Auth;

use Closure;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Facades\Hash;

/**
 * Admin profile page. Adds one rule to Filament's default form: a new
 * password must differ from the current one, so an account flagged for a
 * starter password cannot clear the flag by re-entering it.
 */
class EditProfile extends BaseEditProfile
{
    protected function getPasswordFormComponent(): Component
    {
        /** @var TextInput $component */
        $component = parent::getPasswordFormComponent();

        return $component->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && Hash::check($value, (string) $this->getUser()->getAuthPassword())) {
                $fail(__('message.password_must_differ'));
            }
        });
    }
}
