<?php

namespace App\Filament\Resources\CylinderPrices\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CylinderPricesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('price')->money('INR')->sortable(),
                TextColumn::make('effective_from')->dateTime()->sortable(),
                TextColumn::make('effective_to')->dateTime()->placeholder('Current')->sortable(),
                TextColumn::make('changedBy.name')->label('Changed by')->placeholder('—'),
                TextColumn::make('created_at')->dateTime()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('effective_from', 'desc')
            ->recordActions([])
            ->toolbarActions([]);
    }
}
