<?php

namespace App\Filament\Resources\CylinderPrices\Pages;

use App\Filament\Resources\CylinderPrices\CylinderPriceResource;
use App\Models\CylinderPrice;
use App\Services\PriceService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListCylinderPrices extends ListRecords
{
    protected static string $resource = CylinderPriceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('setPrice')
                ->label('Set New Price')
                ->icon('heroicon-o-plus')
                ->schema([
                    TextInput::make('price')
                        ->label('New cylinder price (MRP)')
                        ->numeric()
                        ->required()
                        ->minValue(0.01)
                        ->prefix('₹')
                        ->helperText(fn () => CylinderPrice::currentPrice()
                            ? 'Current: ₹'.CylinderPrice::currentPrice().' — it will be closed off automatically.'
                            : 'No price set yet.'),
                ])
                ->action(function (array $data): void {
                    app(PriceService::class)->setPrice($data['price'], auth()->user());

                    Notification::make()
                        ->title('New cylinder price is now in effect')
                        ->success()
                        ->send();
                }),
        ];
    }
}
