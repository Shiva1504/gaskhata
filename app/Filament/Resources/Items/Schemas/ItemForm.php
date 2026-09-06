<?php

namespace App\Filament\Resources\Items\Schemas;

use App\Enums\ItemCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(255),

                Select::make('category')
                    ->options(ItemCategory::options())
                    ->required(),

                TextInput::make('unit')->required()->default('piece')->maxLength(50),

                TextInput::make('price')
                    ->label('Selling price (₹)')
                    ->numeric()
                    ->minValue(0)
                    ->helperText('Used to price orders for this item. Leave blank for cylinder items — they use the cylinder price history.')
                    ->hidden(fn (callable $get) => (bool) $get('tracks_full_empty')),

                Toggle::make('tracks_full_empty')
                    ->label('Tracks full / empty stock')
                    ->helperText('Cylinder-type items. Cannot change once the item has stock activity.')
                    ->live()
                    ->disabled(fn (?\App\Models\Item $record) => $record?->hasStockActivity() ?? false),

                Select::make('status')
                    ->options(['active' => 'Active', 'inactive' => 'Inactive'])
                    ->default('active')
                    ->required(),

                TextInput::make('low_stock_threshold')
                    ->numeric()
                    ->minValue(0)
                    ->helperText('Optional. Flag on the dashboard when stock falls to/below this.'),
            ]);
    }
}
