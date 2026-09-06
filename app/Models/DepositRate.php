<?php

namespace App\Models;

use App\Models\Concerns\EffectiveDatedHistory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepositRate extends Model
{
    /** @use HasFactory<\Database\Factories\DepositRateFactory> */
    use HasFactory, EffectiveDatedHistory;

    public const UPDATED_AT = null;

    protected $table = 'deposit_rate_history';

    protected $fillable = ['amount', 'effective_from', 'effective_to', 'changed_by'];

    protected $casts = [
        'amount' => 'decimal:2',
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
    ];

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public static function currentRate(): ?string
    {
        return static::current()->value('amount');
    }
}
