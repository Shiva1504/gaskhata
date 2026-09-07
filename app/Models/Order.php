<?php

namespace App\Models;

use App\Enums\DepositType;
use App\Enums\OrderExchangeType;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Enums\StockVariant;
use App\Models\Concerns\TracksCreator;
use App\Services\StockService;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use RuntimeException;

class Order extends Model
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory, SoftDeletes, TracksCreator;

    protected $fillable = [
        'user_id', 'item_id', 'qty', 'exchange_type', 'amount', 'cylinder_price_id',
        'order_date', 'status', 'created_by',
    ];

    protected $casts = [
        'qty' => 'integer',
        'exchange_type' => OrderExchangeType::class,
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
                $order->exchange_type = null;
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

        static::created(function (Order $order) {
            if ($order->status !== OrderStatus::Delivered) {
                return;
            }

            // Order booked as Delivered straight away — run the same fulfilment
            // the pending -> delivered transition does. Roll the order back if it fails.
            try {
                $order->fulfilDelivery();
            } catch (\Throwable $e) {
                $order->forceDeleteQuietly();
                throw $e;
            }
        });

        static::updating(function (Order $order) {
            if ($order->isDirty('cylinder_price_id')) {
                throw new DomainException('The cylinder price snapshot on an order cannot be changed.');
            }

            if ($order->isDirty('item_id')) {
                throw new DomainException('The item on an order cannot be changed after creation.');
            }

            if ($order->isDirty('exchange_type')) {
                throw new DomainException('The exchange type on an order cannot be changed after creation.');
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
                $order->fulfilDelivery();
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
     * On delivery:
     *  - the ordered item's stock goes out by qty (full for cylinders, available otherwise)
     *  - cylinder order + "empty received": empty-cylinder stock goes up by qty
     *  - cylinder order + "new connection": a deposit is recorded for the customer
     * All in one transaction; any failure (short stock, no deposit rate) aborts the
     * status change.
     */
    protected function fulfilDelivery(): void
    {
        $item = $this->item;

        if (! $item) {
            throw new RuntimeException('Cannot deliver: the order has no item.');
        }

        $svc = app(StockService::class);

        \Illuminate\Support\Facades\DB::transaction(function () use ($svc, $item) {
            $outVariant = $item->tracks_full_empty ? StockVariant::Full : StockVariant::Available;
            $svc->record($item, StockMovementType::OrderOut, $outVariant, -$this->qty, $this);

            if (! $item->tracks_full_empty) {
                return;
            }

            if (! $this->exchange_type) {
                throw new RuntimeException(
                    'Cannot deliver a cylinder order without an exchange type ("Empty received" or "New connection").'
                );
            }

            if ($this->exchange_type === OrderExchangeType::EmptyReceived) {
                $svc->record($item, StockMovementType::ReturnIn, StockVariant::Empty, $this->qty, $this);
            }

            if ($this->exchange_type === OrderExchangeType::NewConnection) {
                Deposit::create([
                    'user_id' => $this->user_id,
                    'item_id' => $item->id,
                    'no_of_cylinders' => $this->qty,
                    'type' => DepositType::Deposit,
                ]);
            }
        });
    }
}
