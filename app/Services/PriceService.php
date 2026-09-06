<?php

namespace App\Services;

use App\Models\CylinderPrice;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PriceService
{
    /**
     * Close the current cylinder price (if any) and open a new one.
     * Never mutates an existing row's price.
     */
    public function setPrice(float|string $price, ?User $user = null, ?Carbon $at = null): CylinderPrice
    {
        if ((float) $price <= 0) {
            throw new InvalidArgumentException('Cylinder price must be greater than zero.');
        }

        $moment = $at ?? now();

        return DB::transaction(function () use ($price, $user, $moment) {
            CylinderPrice::current()->lockForUpdate()->get()
                ->each(fn (CylinderPrice $row) => $row->closeAt($moment));

            return CylinderPrice::create([
                'price' => $price,
                'effective_from' => $moment,
                'effective_to' => null,
                'changed_by' => $user?->id ?? auth()->id(),
                'created_at' => $moment,
            ]);
        });
    }
}
