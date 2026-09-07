<?php

namespace App\Filament\Resources\Items\Tables;

use App\Enums\ItemCategory;
use App\Filament\Concerns\AdminOnlyDeletes;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ItemsTable
{
    use AdminOnlyDeletes;

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('category')->badge()->sortable(),
                TextColumn::make('unit'),
                TextColumn::make('price')->money('INR')->placeholder('—'),
                IconColumn::make('tracks_full_empty')->boolean()->label('Full/Empty'),
                TextColumn::make('status')->badge()
                    ->color(fn ($state) => $state === 'active' ? 'success' : 'gray'),
                TextColumn::make('low_stock_threshold')->label('Low-stock at')->placeholder('—'),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('category')->options(ItemCategory::options()),
                SelectFilter::make('status')->options(['active' => 'Active', 'inactive' => 'Inactive']),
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
