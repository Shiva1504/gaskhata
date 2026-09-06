<?php

namespace App\Enums;

enum OrderExchangeType: string
{
    /** Existing customer handed over empty cylinders in exchange. */
    case EmptyReceived = 'empty_received';

    /** Brand-new customer — no empties; a deposit is taken instead. */
    case NewConnection = 'new_connection';

    public function label(): string
    {
        return match ($this) {
            self::EmptyReceived => 'Empty received',
            self::NewConnection => 'New connection',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
