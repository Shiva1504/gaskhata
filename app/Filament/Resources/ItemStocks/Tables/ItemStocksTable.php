<?php

namespace App\Filament\Resources\ItemStocks\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ItemStocksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('item.name')->label('Item')->searchable()->sortable(),
                TextColumn::make('item.category')->badge(),
                TextColumn::make('status_variant')->label('Variant')->badge(),
                TextColumn::make('qty_available')->label('On hand')->sortable()
                    ->color(fn ($record) => $record->item->low_stock_threshold !== null
                        && $record->qty_available <= $record->item->low_stock_threshold ? 'danger' : null)
                    ->weight('bold'),
                TextColumn::make('item.low_stock_threshold')->label('Low-stock at')->placeholder('—'),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->defaultSort('item.name')
            ->filters([
                SelectFilter::make('status_variant')->options([
                    'full' => 'Full',
                    'empty' => 'Empty',
                    'available' => 'Available',
                ]),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
