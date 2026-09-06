<?php

namespace App\Enums;

enum DepositType: string
{
    case Deposit = 'deposit';
    case Refund = 'refund';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Sign this type contributes to the deposits-held balance. */
    public function sign(): int
    {
        return $this === self::Deposit ? 1 : -1;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
