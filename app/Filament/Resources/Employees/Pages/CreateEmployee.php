<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;

    protected string $role = 'Employee';

    /** @var array<int, string> */
    protected array $permissions = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->role = $data['role'] ?? 'Employee';
        $this->permissions = $data['permissions'] ?? [];
        unset($data['role'], $data['permissions']);

        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->syncRoles([$this->role]);
        $this->record->syncPermissions($this->role === 'Admin' ? [] : $this->permissions);
    }
}
