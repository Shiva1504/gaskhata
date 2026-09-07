<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(static::fields());
    }

    /**
     * Shared customer fields — reused by the Order / Deposit forms' inline "create customer".
     *
     * @return array<int, \Filament\Forms\Components\Component>
     */
    public static function fields(): array
    {
        return [
            TextInput::make('name')
                ->required()
                ->maxLength(255),

            TextInput::make('phone')
                ->tel()
                ->required()
                ->rule('digits:10')
                ->unique(Customer::class, 'phone', ignoreRecord: true)
                ->helperText('Exactly 10 digits. Must be unique.'),

            Textarea::make('address')
                ->rows(3)
                ->columnSpanFull(),
        ];
    }

    /** Label for a customer in a Select — "Name — phone". */
    public static function optionLabel(Customer $customer): string
    {
        return trim("{$customer->name} — {$customer->phone}");
    }
}
