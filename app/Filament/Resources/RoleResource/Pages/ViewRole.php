<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use App\Filament\Roles\RolePermissions;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Spatie\Permission\Models\Role;

/**
 * A role and its permissions, read only.
 */
class ViewRole extends ViewRecord
{
    protected static string $resource = RoleResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->record;

        return [...$data, ...RolePermissions::fill($role)];
    }

    protected function getActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
