<?php

namespace App\Services;

use App\Models\DepositRate;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DepositRateService
{
    /**
     * Close the current deposit rate (if any) and open a new one.
     * Never mutates an existing row's amount.
     */
    public function setRate(float|string $amount, ?User $user = null, ?Carbon $at = null): DepositRate
    {
        if ((float) $amount <= 0) {
            throw new InvalidArgumentException('Deposit rate must be greater than zero.');
        }

        $moment = $at ?? now();

        return DB::transaction(function () use ($amount, $user, $moment) {
            DepositRate::current()->lockForUpdate()->get()
                ->each(fn (DepositRate $row) => $row->closeAt($moment));

            return DepositRate::create([
                'amount' => $amount,
                'effective_from' => $moment,
                'effective_to' => null,
                'changed_by' => $user?->id ?? auth()->id(),
                'created_at' => $moment,
            ]);
        });
    }
}
