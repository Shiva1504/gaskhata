<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderExchangeType;
use App\Enums\OrderStatus;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use App\Models\CylinderPrice;
use App\Models\Item;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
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
                    ->getOptionLabelFromRecordUsing(fn ($record) => CustomerForm::optionLabel($record))
                    ->searchable(['name', 'phone'])
                    ->preload()
                    ->required()
                    ->createOptionForm(CustomerForm::fields())
                    ->createOptionModalHeading('New customer'),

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

                Radio::make('exchange_type')
                    ->label('Cylinder exchange')
                    ->options(OrderExchangeType::options())
                    ->descriptions([
                        'empty_received' => 'Customer handed over empty cylinders — empty stock goes up by the order qty on delivery.',
                        'new_connection' => 'New customer, no empties — a deposit is recorded for them automatically on delivery.',
                    ])
                    ->required(fn (callable $get) => (bool) optional(Item::find($get('item_id')))->tracks_full_empty)
                    ->visible(fn (callable $get) => (bool) optional(Item::find($get('item_id')))->tracks_full_empty)
                    ->disabledOn('edit'),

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
                    ->default(OrderStatus::Delivered->value)
                    ->helperText('Delivered runs stock movement + auto-deposit immediately. Ensure stock (and deposit rate for new connections) is set.')
                    ->required()
                    ->disableOptionWhen(fn (string $value, ?\App\Models\Order $record) =>
                        $record?->status?->isTerminal() && $value !== $record->status->value),
            ]);
    }
}
