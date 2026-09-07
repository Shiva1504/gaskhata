<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Filament\Concerns\AdminOnlyDeletes;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    use AdminOnlyDeletes;

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('customer.name')->searchable()->sortable(),
                TextColumn::make('customer.phone')->label('Phone')->searchable()->toggleable(),
                TextColumn::make('item.name')->label('Item')->sortable(),
                TextColumn::make('qty')->label('Qty'),
                TextColumn::make('exchange_type')->label('Exchange')->badge()->placeholder('—'),
                TextColumn::make('amount')->money('INR')->sortable(),
                TextColumn::make('cylinderPrice.price')->label('Unit price')->money('INR'),
                TextColumn::make('status')->badge()
                    ->color(fn (OrderStatus $state) => match ($state) {
                        OrderStatus::Pending => 'warning',
                        OrderStatus::Delivered => 'success',
                        OrderStatus::Cancelled => 'danger',
                    }),
                TextColumn::make('order_date')->date()->sortable(),
                TextColumn::make('creator.name')->label('Booked by')->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options(OrderStatus::options()),
                SelectFilter::make('user_id')->label('Customer')
                    ->relationship('customer', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => CustomerForm::optionLabel($record))
                    ->searchable(['name', 'phone']),
                Filter::make('order_date')
                    ->schema([
                        \Filament\Forms\Components\DatePicker::make('from'),
                        \Filament\Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $q, array $data) => $q
                        ->when($data['from'], fn ($q, $d) => $q->whereDate('order_date', '>=', $d))
                        ->when($data['until'], fn ($q, $d) => $q->whereDate('order_date', '<=', $d))),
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
