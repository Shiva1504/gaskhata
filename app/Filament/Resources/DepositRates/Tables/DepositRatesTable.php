<?php

namespace App\Filament\Resources\DepositRates\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DepositRatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('amount')->money('INR')->label('Deposit per cylinder')->sortable(),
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
