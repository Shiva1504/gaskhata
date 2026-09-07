<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Filament\Concerns\AdminOnlyDeletes;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomersTable
{
    use AdminOnlyDeletes;

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('address')->limit(40)->wrap(),
                TextColumn::make('creator.name')->label('Added by')->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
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
