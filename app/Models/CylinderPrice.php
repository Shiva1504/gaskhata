<?php

namespace App\Models;

use App\Models\Concerns\EffectiveDatedHistory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CylinderPrice extends Model
{
    /** @use HasFactory<\Database\Factories\CylinderPriceFactory> */
    use HasFactory, EffectiveDatedHistory;

    public const UPDATED_AT = null;

    protected $table = 'cylinder_price_history';

    protected $fillable = ['price', 'effective_from', 'effective_to', 'changed_by'];

    protected $casts = [
        'price' => 'decimal:2',
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
    ];

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public static function currentPrice(): ?string
    {
        return static::current()->value('price');
    }
}
