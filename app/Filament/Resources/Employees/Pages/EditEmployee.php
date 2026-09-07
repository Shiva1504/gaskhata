<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Concerns\AdminOnlyDeletes;
use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\EditRecord;

class EditEmployee extends EditRecord
{
    use AdminOnlyDeletes;

    protected static string $resource = EmployeeResource::class;

    protected string $role = 'Employee';

    /** @var array<int, string> */
    protected array $permissions = [];

    protected function getHeaderActions(): array
    {
        return static::adminRecordActions();
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['role'] = $this->record->roles->first()?->name ?? 'Employee';
        $data['permissions'] = $this->record->getDirectPermissions()->pluck('name')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->role = $data['role'] ?? 'Employee';
        $this->permissions = $data['permissions'] ?? [];
        unset($data['role'], $data['permissions']);

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->syncRoles([$this->role]);
        $this->record->syncPermissions($this->role === 'Admin' ? [] : $this->permissions);
    }
}
