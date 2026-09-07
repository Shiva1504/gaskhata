<?php

namespace App\Models;

use App\Enums\ItemCategory;
use App\Models\Concerns\TracksCreator;
use App\Observers\ItemObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(ItemObserver::class)]
class Item extends Model
{
    /** @use HasFactory<\Database\Factories\ItemFactory> */
    use HasFactory, SoftDeletes, TracksCreator;

    protected $fillable = [
        'name', 'category', 'unit', 'price', 'tracks_full_empty', 'status', 'low_stock_threshold', 'created_by',
    ];

    protected $casts = [
        'category' => ItemCategory::class,
        'price' => 'decimal:2',
        'tracks_full_empty' => 'boolean',
        'low_stock_threshold' => 'integer',
    ];

    public function stocks(): HasMany
    {
        return $this->hasMany(ItemStock::class);
    }

    /**
     * Stock variants this item keeps balances for.
     *
     * @return array<int, \App\Enums\StockVariant>
     */
    public function stockVariants(): array
    {
        return $this->tracks_full_empty
            ? [\App\Enums\StockVariant::Full, \App\Enums\StockVariant::Empty]
            : [\App\Enums\StockVariant::Available];
    }

    public function hasStockActivity(): bool
    {
        return $this->stocks()->where('qty_available', '!=', 0)->exists()
            || $this->movements()->exists();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** The cylinder item used for automatic order-delivery stock movements. */
    public static function defaultCylinder(): ?self
    {
        return static::query()
            ->where('category', \App\Enums\ItemCategory::Cylinder->value)
            ->where('status', 'active')
            ->orderBy('id')
            ->first();
    }
}
