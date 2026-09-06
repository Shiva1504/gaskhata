<?php

namespace App\Models;

use App\Enums\StockMovementType;
use App\Enums\StockVariant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class StockMovement extends Model
{
    /** @use HasFactory<\Database\Factories\StockMovementFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'item_id', 'type', 'status_affected', 'qty',
        'reference_type', 'reference_id', 'notes', 'created_by', 'created_at',
    ];

    protected $casts = [
        'type' => StockMovementType::class,
        'status_affected' => StockVariant::class,
        'qty' => 'integer',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new RuntimeException('Stock movements are an immutable audit log.'));
        static::deleting(fn () => throw new RuntimeException('Stock movements cannot be deleted.'));
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
