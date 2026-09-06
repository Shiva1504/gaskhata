<?php

namespace App\Filament\Concerns;

trait RequiresDashboardPermission
{
    public static function canView(): bool
    {
        return auth()->user()?->can('view_dashboard') ?? false;
    }
}
