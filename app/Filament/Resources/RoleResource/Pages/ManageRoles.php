<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;
use Spatie\Permission\Models\Permission;

class ManageRoles extends ManageRecords
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['guard_name'] = 'web';
        unset($data['permissions']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->syncPermissions($this->data['permissions'] ?? []);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['permissions']);

        return $data;
    }

    protected function afterSave(): void
    {
        $this->syncPermissions($this->data['permissions'] ?? []);
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function syncPermissions(array $permissionNames): void
    {
        foreach ($permissionNames as $name) {
            Permission::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $this->record->syncPermissions($permissionNames);
    }
}
