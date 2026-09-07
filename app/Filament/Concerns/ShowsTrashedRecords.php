<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Keeps trashed rows reachable by the resource (table filter, route binding for
 * restore / force-delete). Default listing still hides them via TrashedFilter.
 */
trait ShowsTrashedRecords
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
