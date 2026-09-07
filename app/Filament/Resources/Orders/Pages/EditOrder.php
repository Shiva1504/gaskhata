<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Concerns\AdminOnlyDeletes;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    use AdminOnlyDeletes;

    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return static::adminRecordActions();
    }
}
