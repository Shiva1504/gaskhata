<?php

namespace App\Models;

use App\Enums\StockVariant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class ItemStock extends Model
{
    protected $table = 'item_stock';

    protected $fillable = ['item_id', 'status_variant', 'qty_available'];

    protected $casts = [
        'status_variant' => StockVariant::class,
        'qty_available' => 'integer',
    ];

    /**
     * When true, `qty_available` may be written. Only StockService flips this.
     * Guarantees stock balances only ever move through a logged stock movement.
     */
    public static bool $balanceWritable = false;

    protected static function booted(): void
    {
        static::updating(function (ItemStock $stock) {
            if ($stock->isDirty('qty_available') && ! static::$balanceWritable) {
                throw new RuntimeException(
                    'item_stock.qty_available cannot be edited directly; use StockService.'
                );
            }
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
