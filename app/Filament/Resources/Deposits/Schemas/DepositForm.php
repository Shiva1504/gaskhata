<?php

namespace App\Filament\Resources\Deposits\Schemas;

use App\Enums\DepositType;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use App\Models\DepositRate;
use App\Models\Item;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DepositForm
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

                Select::make('type')
                    ->options(DepositType::options())
                    ->default(DepositType::Deposit->value)
                    ->required()
                    ->live()
                    ->disabledOn('edit'),

                TextInput::make('no_of_cylinders')
                    ->label('Number of cylinders')
                    ->integer()
                    ->minValue(1)
                    ->required()
                    ->disabledOn('edit')
                    ->live(onBlur: true),

                Select::make('item_id')
                    ->label('Cylinder item (empties returned)')
                    ->options(Item::where('tracks_full_empty', true)->where('status', 'active')
                        ->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => Item::defaultCylinder()?->id)
                    ->required()
                    ->disabledOn('edit')
                    ->visible(fn (callable $get) => $get('type') === DepositType::Refund->value),

                Placeholder::make('current_rate')
                    ->label('Current deposit rate')
                    ->content(fn () => DepositRate::currentRate()
                        ? '₹'.DepositRate::currentRate().' per cylinder'
                        : 'No rate set — transaction cannot be recorded')
                    ->visibleOn('create'),

                TextInput::make('amount')
                    ->label('Amount (₹)')
                    ->numeric()
                    ->minValue(0)
                    ->helperText('Leave blank to auto-calculate cylinders × current rate. Enter a value to override.')
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation) => $operation !== 'create'),
            ]);
    }
}
