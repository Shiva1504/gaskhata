<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Models\CylinderPrice;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Customer')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('qty')
                    ->label('Quantity (cylinders)')
                    ->integer()
                    ->minValue(1)
                    ->required()
                    ->live(onBlur: true),

                Placeholder::make('current_price')
                    ->label('Current cylinder price')
                    ->content(fn () => CylinderPrice::currentPrice()
                        ? '₹'.CylinderPrice::currentPrice()
                        : 'No price set — order cannot be created')
                    ->visibleOn('create'),

                TextInput::make('amount')
                    ->label('Amount (₹)')
                    ->numeric()
                    ->minValue(0)
                    ->helperText('Leave blank to auto-calculate qty × current price. Enter a value to override.')
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation) => $operation !== 'create'),

                DatePicker::make('order_date')
                    ->default(now())
                    ->required(),

                Select::make('status')
                    ->options(OrderStatus::options())
                    ->default(OrderStatus::Pending->value)
                    ->required()
                    ->disableOptionWhen(fn (string $value, ?\App\Models\Order $record) =>
                        $record?->status?->isTerminal() && $value !== $record->status->value),
            ]);
    }
}
