<?php

namespace App\Models;

use App\Enums\DepositType;
use App\Models\Concerns\TracksCreator;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class Deposit extends Model
{
    /** @use HasFactory<\Database\Factories\DepositFactory> */
    use HasFactory, TracksCreator;

    protected $fillable = [
        'user_id', 'no_of_cylinders', 'amount', 'deposit_rate_id', 'type', 'created_by',
    ];

    protected $casts = [
        'no_of_cylinders' => 'integer',
        'amount' => 'decimal:2',
        'type' => DepositType::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (Deposit $deposit) {
            $deposit->type ??= DepositType::Deposit;

            if (! $deposit->deposit_rate_id) {
                $rate = DepositRate::current()->first();

                if (! $rate) {
                    throw new RuntimeException('Cannot record a deposit: no current deposit rate is set.');
                }

                $deposit->deposit_rate_id = $rate->id;
            }

            if (blank($deposit->amount) || (float) $deposit->amount <= 0) {
                $unit = DepositRate::whereKey($deposit->deposit_rate_id)->value('amount');
                $deposit->amount = bcmul((string) $deposit->no_of_cylinders, (string) $unit, 2);
            }
        });

        static::updating(function (Deposit $deposit) {
            if ($deposit->isDirty('deposit_rate_id')) {
                throw new DomainException('The deposit rate snapshot on a transaction cannot be changed.');
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'user_id');
    }

    public function depositRate(): BelongsTo
    {
        return $this->belongsTo(DepositRate::class, 'deposit_rate_id');
    }

    public function scopeOfType(Builder $query, DepositType $type): Builder
    {
        return $query->where('type', $type->value);
    }

    /** Net deposits currently held: sum(deposits) − sum(refunds). */
    public static function heldTotal(): string
    {
        $deposits = (string) static::ofType(DepositType::Deposit)->sum('amount');
        $refunds = (string) static::ofType(DepositType::Refund)->sum('amount');

        return bcsub($deposits, $refunds, 2);
    }
}
