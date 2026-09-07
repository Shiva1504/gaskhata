<?php

namespace App\Filament\Resources\Deposits\Pages;

use App\Filament\Concerns\AdminOnlyDeletes;
use App\Filament\Resources\Deposits\DepositResource;
use Filament\Resources\Pages\EditRecord;

class EditDeposit extends EditRecord
{
    use AdminOnlyDeletes;

    protected static string $resource = DepositResource::class;

    protected function getHeaderActions(): array
    {
        return static::adminRecordActions();
    }
}
