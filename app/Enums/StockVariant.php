<?php

namespace App\Enums;

enum StockVariant: string
{
    case Full = 'full';
    case Empty = 'empty';
    case Available = 'available';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
