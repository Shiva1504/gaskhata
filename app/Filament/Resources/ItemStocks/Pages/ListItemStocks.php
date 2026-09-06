<?php

namespace App\Filament\Resources\ItemStocks\Pages;

use App\Enums\StockMovementType;
use App\Enums\StockVariant;
use App\Filament\Resources\ItemStocks\ItemStockResource;
use App\Models\Item;
use App\Services\StockService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListItemStocks extends ListRecords
{
    protected static string $resource = ItemStockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->movementAction('stockIn', 'Stock In', StockMovementType::StockIn),
            $this->movementAction('stockOut', 'Stock Out', StockMovementType::StockOut),
            $this->adjustmentAction(),
        ];
    }

    private function itemField(): Select
    {
        return Select::make('item_id')
            ->label('Item')
            ->options(Item::where('status', 'active')->orderBy('name')->pluck('name', 'id'))
            ->searchable()
            ->required()
            ->live();
    }

    private function variantField(): Select
    {
        return Select::make('variant')
            ->label('Variant')
            ->options(function (callable $get) {
                $item = Item::find($get('item_id'));

                if (! $item) {
                    return [];
                }

                return collect($item->stockVariants())
                    ->mapWithKeys(fn (StockVariant $v) => [$v->value => $v->label()])->all();
            })
            ->required()
            ->visible(fn (callable $get) => (bool) $get('item_id'));
    }

    private function movementAction(string $name, string $label, StockMovementType $type): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($type === StockMovementType::StockIn ? 'heroicon-o-arrow-down-tray' : 'heroicon-o-arrow-up-tray')
            ->schema([
                $this->itemField(),
                $this->variantField(),
                TextInput::make('qty')->label('Quantity')->integer()->minValue(1)->required(),
                Textarea::make('notes')->rows(2),
            ])
            ->action(function (array $data) use ($type): void {
                $item = Item::findOrFail($data['item_id']);
                $variant = isset($data['variant']) ? StockVariant::from($data['variant']) : null;
                $qty = (int) $data['qty'];

                app(StockService::class)->record(
                    $item,
                    $type,
                    $variant,
                    $type === StockMovementType::StockIn ? $qty : -$qty,
                    null,
                    $data['notes'] ?? null,
                    auth()->user(),
                );

                Notification::make()->title($type->label().' recorded')->success()->send();
            });
    }

    private function adjustmentAction(): Action
    {
        return Action::make('adjust')
            ->label('Adjustment')
            ->icon('heroicon-o-wrench-screwdriver')
            ->color('warning')
            ->schema([
                $this->itemField(),
                $this->variantField(),
                TextInput::make('qty')
                    ->label('Signed change (e.g. -3 for loss, 2 for surplus)')
                    ->integer()
                    ->required()
                    ->rule('not_in:0'),
                Textarea::make('notes')->label('Reason (required)')->rows(2)->required(),
            ])
            ->action(function (array $data): void {
                $item = Item::findOrFail($data['item_id']);
                $variant = isset($data['variant']) ? StockVariant::from($data['variant']) : null;

                app(StockService::class)->adjust($item, $variant, (int) $data['qty'], $data['notes'], auth()->user());

                Notification::make()->title('Stock adjustment recorded')->success()->send();
            });
    }
}
