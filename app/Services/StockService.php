<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Enums\StockVariant;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\StockMovement;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    /**
     * The single sanctioned path for changing a stock balance.
     * Writes one stock_movements row and moves the matching item_stock balance
     * by the same signed delta, atomically. Never lets a balance go negative.
     */
    public function record(
        Item $item,
        StockMovementType $type,
        ?StockVariant $variant,
        int $qtyDelta,
        ?Model $reference = null,
        ?string $notes = null,
        ?User $user = null,
    ): StockMovement {
        if ($qtyDelta === 0) {
            throw new InvalidArgumentException('Stock movement quantity cannot be zero.');
        }

        if ($type->requiresNotes() && blank(trim((string) $notes))) {
            throw new InvalidArgumentException('A note/reason is required for a stock adjustment.');
        }

        $variant = $this->resolveVariant($item, $variant);

        return DB::transaction(function () use ($item, $type, $variant, $qtyDelta, $reference, $notes, $user) {
            /** @var ItemStock $stock */
            $stock = ItemStock::query()
                ->where('item_id', $item->id)
                ->where('status_variant', $variant->value)
                ->lockForUpdate()
                ->first();

            if (! $stock) {
                throw new DomainException("Item '{$item->name}' has no '{$variant->value}' stock bucket.");
            }

            $newQty = $stock->qty_available + $qtyDelta;

            if ($newQty < 0) {
                throw new DomainException(
                    "Insufficient {$variant->value} stock for '{$item->name}': have {$stock->qty_available}, need ".abs($qtyDelta).'.'
                );
            }

            $movement = StockMovement::create([
                'item_id' => $item->id,
                'type' => $type->value,
                'status_affected' => $variant->value,
                'qty' => $qtyDelta,
                'reference_type' => $reference ? $this->referenceType($reference) : null,
                'reference_id' => $reference?->getKey(),
                'notes' => $notes,
                'created_by' => $user?->id ?? auth()->id(),
                'created_at' => now(),
            ]);

            ItemStock::$balanceWritable = true;

            try {
                $stock->update(['qty_available' => $newQty]);
            } finally {
                ItemStock::$balanceWritable = false;
            }

            return $movement;
        });
    }

    public function stockIn(Item $item, ?StockVariant $variant, int $qty, ?string $notes = null, ?User $user = null): StockMovement
    {
        return $this->record($item, StockMovementType::StockIn, $variant, abs($qty), null, $notes, $user);
    }

    public function stockOut(Item $item, ?StockVariant $variant, int $qty, ?string $notes = null, ?User $user = null): StockMovement
    {
        return $this->record($item, StockMovementType::StockOut, $variant, -abs($qty), null, $notes, $user);
    }

    public function adjust(Item $item, ?StockVariant $variant, int $signedQty, string $notes, ?User $user = null): StockMovement
    {
        return $this->record($item, StockMovementType::Adjustment, $variant, $signedQty, null, $notes, $user);
    }

    private function resolveVariant(Item $item, ?StockVariant $variant): StockVariant
    {
        if (! $item->tracks_full_empty) {
            return StockVariant::Available;
        }

        if (! in_array($variant, [StockVariant::Full, StockVariant::Empty], true)) {
            throw new InvalidArgumentException("Item '{$item->name}' tracks full/empty; specify which variant.");
        }

        return $variant;
    }

    private function referenceType(Model $reference): string
    {
        return match (class_basename($reference)) {
            'Order' => 'order',
            'Deposit' => 'deposit',
            default => 'manual',
        };
    }
}
