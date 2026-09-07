<?php

namespace App\Filament\Resources\Deposits\Tables;

use App\Enums\DepositType;
use App\Filament\Concerns\AdminOnlyDeletes;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DepositsTable
{
    use AdminOnlyDeletes;

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('customer.name')->searchable()->sortable(),
                TextColumn::make('customer.phone')->label('Phone')->searchable()->toggleable(),
                TextColumn::make('type')->badge()
                    ->color(fn (DepositType $state) => $state === DepositType::Deposit ? 'success' : 'warning'),
                TextColumn::make('no_of_cylinders')->label('Cylinders'),
                TextColumn::make('item.name')->label('Cyl. item')->placeholder('—')->toggleable(),
                TextColumn::make('amount')->money('INR')->sortable(),
                TextColumn::make('depositRate.amount')->label('Rate')->money('INR'),
                TextColumn::make('creator.name')->label('Recorded by')->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('type')->options(DepositType::options()),
                SelectFilter::make('user_id')->label('Customer')
                    ->relationship('customer', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => CustomerForm::optionLabel($record))
                    ->searchable(['name', 'phone']),
                static::trashedFilter(),
            ])
            ->recordActions([
                EditAction::make(),
                ...static::adminRowActions(),
            ])
            ->toolbarActions([
                BulkActionGroup::make(static::adminBulkActions()),
            ]);
    }
}
