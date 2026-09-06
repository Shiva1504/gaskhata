<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\TracksCreator;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class Order extends Model
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory, TracksCreator;

    protected $fillable = [
        'user_id', 'qty', 'amount', 'cylinder_price_id', 'order_date', 'status', 'created_by',
    ];

    protected $casts = [
        'qty' => 'integer',
        'amount' => 'decimal:2',
        'order_date' => 'date',
        'status' => OrderStatus::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->status ??= OrderStatus::Pending;
            $order->order_date ??= now()->toDateString();

            if (! $order->cylinder_price_id) {
                $price = CylinderPrice::current()->first();

                if (! $price) {
                    throw new RuntimeException('Cannot create an order: no current cylinder price is set.');
                }

                $order->cylinder_price_id = $price->id;
            }

            if (blank($order->amount) || (float) $order->amount <= 0) {
                $unit = CylinderPrice::whereKey($order->cylinder_price_id)->value('price');
                $order->amount = bcmul((string) $order->qty, (string) $unit, 2);
            }
        });

        static::updating(function (Order $order) {
            if (! $order->isDirty('status')) {
                return;
            }

            /** @var OrderStatus $from */
            $from = $order->getOriginal('status') instanceof OrderStatus
                ? $order->getOriginal('status')
                : OrderStatus::from($order->getOriginal('status'));

            if ($from->isTerminal()) {
                throw new DomainException("Order status '{$from->value}' is final and cannot change.");
            }
        });

        static::updating(function (Order $order) {
            // The price snapshot is fixed at creation and never moves afterwards.
            if ($order->isDirty('cylinder_price_id')) {
                throw new DomainException('The cylinder price snapshot on an order cannot be changed.');
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'user_id');
    }

    public function cylinderPrice(): BelongsTo
    {
        return $this->belongsTo(CylinderPrice::class, 'cylinder_price_id');
    }
}
