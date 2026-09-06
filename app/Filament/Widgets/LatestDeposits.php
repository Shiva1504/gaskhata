<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RequiresDashboardPermission;
use App\Models\Deposit;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestDeposits extends TableWidget
{
    use RequiresDashboardPermission;

    protected static ?string $heading = 'Recent deposits';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Deposit::query()->latest('id')->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('id')->label('#'),
                TextColumn::make('customer.name')->label('Customer'),
                TextColumn::make('type')->badge(),
                TextColumn::make('no_of_cylinders')->label('Cyl.'),
                TextColumn::make('amount')->money('INR'),
                TextColumn::make('created_at')->dateTime(),
            ]);
    }
}
