<?php

namespace App\Filament\Resources\DepositRates\Pages;

use App\Filament\Resources\DepositRates\DepositRateResource;
use App\Models\DepositRate;
use App\Services\DepositRateService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListDepositRates extends ListRecords
{
    protected static string $resource = DepositRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('setRate')
                ->label('Set New Deposit Rate')
                ->icon('heroicon-o-plus')
                ->schema([
                    TextInput::make('amount')
                        ->label('New deposit per cylinder')
                        ->numeric()
                        ->required()
                        ->minValue(0.01)
                        ->prefix('₹')
                        ->helperText(fn () => DepositRate::currentRate()
                            ? 'Current: ₹'.DepositRate::currentRate().' — it will be closed off automatically.'
                            : 'No deposit rate set yet.'),
                ])
                ->action(function (array $data): void {
                    app(DepositRateService::class)->setRate($data['amount'], auth()->user());

                    Notification::make()
                        ->title('New deposit rate is now in effect')
                        ->success()
                        ->send();
                }),
        ];
    }
}
