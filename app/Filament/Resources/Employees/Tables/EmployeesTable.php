<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Filament\Concerns\AdminOnlyDeletes;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EmployeesTable
{
    use AdminOnlyDeletes;

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->sortable(),
                TextColumn::make('roles.name')->label('Role')->badge(),
                TextColumn::make('status')->badge()
                    ->color(fn ($state) => $state->value === 'active' ? 'success' : 'gray'),
                TextColumn::make('permissions_count')->counts('permissions')->label('Perms'),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ]),
                SelectFilter::make('roles')->relationship('roles', 'name')->label('Role'),
                static::trashedFilter(),
            ])
            ->recordActions([
                EditAction::make(),
                ...static::adminRowActions(),
            ])
            ->toolbarActions([
                BulkActionGroup::make(static::adminBulkActions()),
            ]);
    }
}
