<?php

namespace App\Filament\Concerns;

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Filters\TrashedFilter;

/**
 * Shared soft-delete wiring: only an Admin may delete / force-delete / restore
 * records, and only an Admin sees trashed rows.
 *
 * The Admin gate must not clobber each action's own trashed-state rule:
 *  - Delete* rules live in ->hidden(), so we add our gate via ->visible().
 *  - Restore / ForceDelete single-record rules live in ->visible(), so we add
 *    our gate via ->hidden(); their bulk variants use ->hidden(), so ->visible().
 * isHidden() = hidden(...) || ! visible(...), so both conditions are enforced.
 */
trait AdminOnlyDeletes
{
    public static function isAdmin(): bool
    {
        return auth()->user()?->hasRole('Admin') ?? false;
    }

    protected static function adminOnly(): \Closure
    {
        return fn (): bool => static::isAdmin();
    }

    protected static function notAdmin(): \Closure
    {
        return fn (): bool => ! static::isAdmin();
    }

    /** Header actions for an Edit page. */
    public static function adminRecordActions(): array
    {
        return [
            DeleteAction::make()->visible(static::adminOnly()),
            RestoreAction::make()->hidden(static::notAdmin()),
            ForceDeleteAction::make()->hidden(static::notAdmin()),
        ];
    }

    /** Per-row table actions. */
    public static function adminRowActions(): array
    {
        return [
            DeleteAction::make()->visible(static::adminOnly()),
            RestoreAction::make()->hidden(static::notAdmin()),
            ForceDeleteAction::make()->hidden(static::notAdmin()),
        ];
    }

    /** Bulk actions to nest inside a BulkActionGroup (all use ->hidden() internally). */
    public static function adminBulkActions(): array
    {
        return [
            DeleteBulkAction::make()->visible(static::adminOnly()),
            RestoreBulkAction::make()->visible(static::adminOnly()),
            ForceDeleteBulkAction::make()->visible(static::adminOnly()),
        ];
    }

    public static function trashedFilter(): TrashedFilter
    {
        return TrashedFilter::make()->visible(fn (): bool => static::isAdmin());
    }
}
