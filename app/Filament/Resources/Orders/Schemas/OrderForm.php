<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Models\CylinderPrice;
use App\Models\Item;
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

                Select::make('item_id')
                    ->label('Item')
                    ->options(Item::where('status', 'active')->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required()
                    ->live()
                    ->disabledOn('edit')
                    ->default(fn () => Item::defaultCylinder()?->id),

                TextInput::make('qty')
                    ->label('Quantity')
                    ->integer()
                    ->minValue(1)
                    ->required()
                    ->live(onBlur: true),

                Placeholder::make('unit_price')
                    ->label('Unit price')
                    ->content(function (callable $get) {
                        $item = Item::find($get('item_id'));

                        if (! $item) {
                            return 'Select an item';
                        }

                        if ($item->tracks_full_empty) {
                            return CylinderPrice::currentPrice()
                                ? '₹'.CylinderPrice::currentPrice().' (cylinder price)'
                                : 'No cylinder price set — order cannot be created';
                        }

                        return $item->price !== null
                            ? '₹'.number_format((float) $item->price, 2).' (item price)'
                            : 'No price on this item — enter the amount manually';
                    })
                    ->visibleOn('create'),

                TextInput::make('amount')
                    ->label('Amount (₹)')
                    ->numeric()
                    ->minValue(0)
                    ->helperText('Leave blank to auto-calculate qty × unit price. Enter a value to override.')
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
