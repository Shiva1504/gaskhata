<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Concerns\AdminOnlyDeletes;
use App\Filament\Resources\Customers\CustomerResource;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    use AdminOnlyDeletes;

    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return static::adminRecordActions();
    }
}
