<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RequiresDashboardPermission;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestOrders extends TableWidget
{
    use RequiresDashboardPermission;

    protected static ?string $heading = 'Recent orders';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Order::query()->latest('id')->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('id')->label('#'),
                TextColumn::make('customer.name')->label('Customer'),
                TextColumn::make('qty')->label('Qty'),
                TextColumn::make('amount')->money('INR'),
                TextColumn::make('status')->badge(),
                TextColumn::make('order_date')->date(),
            ]);
    }
}
