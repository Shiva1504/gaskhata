<?php

namespace App\Filament\Resources\DepositRates;

use App\Filament\Concerns\GatedByPermission;
use App\Filament\Resources\DepositRates\Pages\ListDepositRates;
use App\Filament\Resources\DepositRates\Tables\DepositRatesTable;
use App\Models\DepositRate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DepositRateResource extends Resource
{
    use GatedByPermission;

    protected static string $permission = 'manage_prices';

    protected static ?string $model = DepositRate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $modelLabel = 'deposit rate';

    protected static ?string $navigationLabel = 'Deposit Rates';

    public static function table(Table $table): Table
    {
        return DepositRatesTable::configure($table);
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
            'index' => ListDepositRates::route('/'),
        ];
    }
}
