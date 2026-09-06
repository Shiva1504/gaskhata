<?php

namespace App\Filament\Resources\ItemStocks;

use App\Filament\Concerns\GatedByPermission;
use App\Filament\Resources\ItemStocks\Pages\ListItemStocks;
use App\Filament\Resources\ItemStocks\Tables\ItemStocksTable;
use App\Models\ItemStock;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ItemStockResource extends Resource
{
    use GatedByPermission;

    protected static string $permission = 'manage_stock';

    protected static ?string $model = ItemStock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $modelLabel = 'stock level';

    protected static ?string $navigationLabel = 'Stock Levels';

    public static function table(Table $table): Table
    {
        return ItemStocksTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItemStocks::route('/'),
        ];
    }
}
