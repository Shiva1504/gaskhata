<?php

namespace App\Filament\Concerns;

/**
 * Gates a Filament resource/page behind a single spatie permission.
 * Set `protected static string $permission` on the using class.
 */
trait GatedByPermission
{
    public static function canAccess(): bool
    {
        return auth()->user()?->can(static::$permission) ?? false;
    }
}
