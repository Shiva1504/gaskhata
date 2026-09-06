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

            $order->item_id ??= Item::defaultCylinder()?->id;
            $item = $order->item_id ? Item::find($order->item_id) : null;

            if (! $item) {
                throw new RuntimeException('Cannot create an order: an item must be selected.');
            }

            if ($item->tracks_full_empty) {
                // Cylinder items are priced from the cylinder price history.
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
            } else {
                // Non-cylinder items are priced from the items master.
                $order->cylinder_price_id = null;

                if (blank($order->amount) || (float) $order->amount <= 0) {
                    if (blank($item->price)) {
                        throw new RuntimeException(
                            "Cannot create an order: item '{$item->name}' has no price. Set a price on the item or enter the amount."
                        );
                    }

                    $order->amount = bcmul((string) $order->qty, (string) $item->price, 2);
                }
            }
        });

        static::updating(function (Order $order) {
            if ($order->isDirty('cylinder_price_id')) {
                throw new DomainException('The cylinder price snapshot on an order cannot be changed.');
            }

            if ($order->isDirty('item_id')) {
                throw new DomainException('The item on an order cannot be changed after creation.');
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
     * On delivery the ordered item's stock goes out by qty:
     *  - cylinder items: full-cylinder stock
     *  - other items: available stock
     * Empty cylinders are NOT collected here — that happens on a deposit refund.
     * Insufficient stock throws and aborts the status change.
     */
    protected function moveStockForDelivery(): void
    {
        $item = $this->item;

        if (! $item) {
            throw new RuntimeException('Cannot deliver: the order has no item.');
        }

        $variant = $item->tracks_full_empty ? StockVariant::Full : StockVariant::Available;

        app(StockService::class)->record(
            $item,
            StockMovementType::OrderOut,
            $variant,
            -$this->qty,
            $this,
        );
    }
}
