<?php

namespace App\Filament\Pages;

use App\Models\Item;
use App\Reports\DepositReport;
use App\Reports\ItemStockReport;
use App\Reports\OrderReport;
use App\Reports\RateHistoryReport;
use App\Reports\Report;
use App\Reports\ReportDownloader;
use App\Reports\StockMovementReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Reports extends Page
{
    protected string $view = 'filament.pages.reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowDown;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_reports') ?? false;
    }

    protected function download(Report $report)
    {
        return ReportDownloader::csv($report);
    }

    protected function dateRangeFields(): array
    {
        return [
            DatePicker::make('from'),
            DatePicker::make('until'),
        ];
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('orders')
                ->label('Orders report')
                ->icon('heroicon-o-clipboard-document-list')
                ->schema($this->dateRangeFields())
                ->action(fn (array $data) => $this->download(
                    new OrderReport($data['from'] ?? null, $data['until'] ?? null),
                )),

            Action::make('deposits')
                ->label('Deposits report')
                ->icon('heroicon-o-banknotes')
                ->schema([
                    ...$this->dateRangeFields(),
                    Select::make('type')->options(['deposit' => 'Deposit', 'refund' => 'Refund']),
                ])
                ->action(fn (array $data) => $this->download(
                    new DepositReport($data['from'] ?? null, $data['until'] ?? null, $data['type'] ?? null),
                )),

            Action::make('rate_history')
                ->label('Price / deposit-rate history')
                ->icon('heroicon-o-currency-rupee')
                ->schema([
                    Select::make('kind')->options([
                        'cylinder_price' => 'Cylinder price',
                        'deposit_rate' => 'Deposit rate',
                    ])->placeholder('Both'),
                ])
                ->action(fn (array $data) => $this->download(new RateHistoryReport($data['kind'] ?? null))),

            Action::make('stock_movements')
                ->label('Stock movements report')
                ->icon('heroicon-o-list-bullet')
                ->schema([
                    ...$this->dateRangeFields(),
                    Select::make('item_id')->label('Item')
                        ->options(Item::orderBy('name')->pluck('name', 'id'))->searchable(),
                ])
                ->action(fn (array $data) => $this->download(new StockMovementReport(
                    $data['from'] ?? null,
                    $data['until'] ?? null,
                    isset($data['item_id']) ? (int) $data['item_id'] : null,
                ))),

            Action::make('item_stock')
                ->label('Current stock report')
                ->icon('heroicon-o-archive-box')
                ->action(fn () => $this->download(new ItemStockReport)),
        ];
    }
}
