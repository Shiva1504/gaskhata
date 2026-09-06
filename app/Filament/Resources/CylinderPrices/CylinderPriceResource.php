<?php

namespace App\Filament\Resources\CylinderPrices;

use App\Filament\Concerns\GatedByPermission;
use App\Filament\Resources\CylinderPrices\Pages\ListCylinderPrices;
use App\Filament\Resources\CylinderPrices\Tables\CylinderPricesTable;
use App\Models\CylinderPrice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CylinderPriceResource extends Resource
{
    use GatedByPermission;

    protected static string $permission = 'manage_prices';

    protected static ?string $model = CylinderPrice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyRupee;

    protected static ?string $modelLabel = 'cylinder price';

    protected static ?string $navigationLabel = 'Cylinder Prices';

    public static function table(Table $table): Table
    {
        return CylinderPricesTable::configure($table);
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
            'index' => ListCylinderPrices::route('/'),
        ];
    }
}
