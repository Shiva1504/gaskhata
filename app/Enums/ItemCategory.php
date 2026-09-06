<?php

namespace App\Enums;

enum ItemCategory: string
{
    case Cylinder = 'cylinder';
    case Accessory = 'accessory';
    case SparePart = 'spare_part';

    public function label(): string
    {
        return match ($this) {
            self::Cylinder => 'Cylinder',
            self::Accessory => 'Accessory',
            self::SparePart => 'Spare part',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
