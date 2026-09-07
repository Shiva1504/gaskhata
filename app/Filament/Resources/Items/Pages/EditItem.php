<?php

namespace App\Filament\Resources\Items\Pages;

use App\Filament\Concerns\AdminOnlyDeletes;
use App\Filament\Resources\Items\ItemResource;
use Filament\Resources\Pages\EditRecord;

class EditItem extends EditRecord
{
    use AdminOnlyDeletes;

    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        return static::adminRecordActions();
    }
}
