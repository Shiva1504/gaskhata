<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Enums\UserStatus;
use Database\Seeders\RolePermissionSeeder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),

                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation) => $operation === 'create')
                    ->helperText('Leave blank to keep the current password when editing.'),

                Select::make('status')
                    ->options(fn () => collect(UserStatus::cases())
                        ->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all())
                    ->default(UserStatus::Active->value)
                    ->required(),

                Select::make('role')
                    ->label('Role')
                    ->options(['Admin' => 'Admin', 'Employee' => 'Employee'])
                    ->default('Employee')
                    ->required()
                    ->live()
                    ->helperText('Admin has every permission automatically.'),

                Select::make('permissions')
                    ->label('Granular permissions')
                    ->multiple()
                    ->options(collect(RolePermissionSeeder::PERMISSIONS)
                        ->mapWithKeys(fn ($p) => [$p => $p])->all())
                    ->visible(fn (callable $get) => $get('role') !== 'Admin')
                    ->helperText('Direct permissions granted to this employee.'),
            ]);
    }
}
