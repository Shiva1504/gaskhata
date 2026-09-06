<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Enums\StockVariant;
use App\Models\Concerns\TracksCreator;
use App\Services\StockService;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Order extends Model
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory, TracksCreator;

    protected $fillable = [
        'user_id', 'item_id', 'qty', 'amount', 'cylinder_price_id', 'order_date', 'status', 'created_by',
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

            $order->item_id ??= Item::defaultCylinder()?->id;
        });

        static::updating(function (Order $order) {
            if ($order->isDirty('cylinder_price_id')) {
                throw new DomainException('The cylinder price snapshot on an order cannot be changed.');
            }

            if (! $order->isDirty('status')) {
                return;
            }

            $from = $order->getOriginal('status') instanceof OrderStatus
                ? $order->getOriginal('status')
                : OrderStatus::from($order->getOriginal('status'));

            if ($from->isTerminal()) {
                throw new DomainException("Order status '{$from->value}' is final and cannot change.");
            }

            if ($order->status === OrderStatus::Delivered) {
                $order->moveStockForDelivery();
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'user_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function cylinderPrice(): BelongsTo
    {
        return $this->belongsTo(CylinderPrice::class, 'cylinder_price_id');
    }

    /**
     * On delivery: full-cylinder stock out by qty, empty-cylinder stock in by qty
     * (standard LPG exchange model). Both movements are logged and atomic; if
     * full stock is insufficient the exception aborts the status change.
     */
    protected function moveStockForDelivery(): void
    {
        $item = $this->item ?? Item::defaultCylinder();

        if (! $item) {
            throw new RuntimeException('Cannot deliver: no cylinder item is configured for stock movement.');
        }

        $svc = app(StockService::class);

        DB::transaction(function () use ($svc, $item) {
            $svc->record($item, StockMovementType::OrderOut, StockVariant::Full, -$this->qty, $this);
            $svc->record($item, StockMovementType::ReturnIn, StockVariant::Empty, $this->qty, $this);
        });
    }
}
