<?php

use App\Enums\ItemCategory;
use App\Models\CylinderPrice;
use App\Models\DepositRate;
use App\Models\Item;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $current = CylinderPrice::current()->first();

    return view('home', [
        'cylinderPrice' => $current?->price,
        'priceUpdatedAt' => $current?->effective_from,
        'depositRate' => DepositRate::currentRate(),
        'accessories' => Item::query()
            ->where('status', 'active')
            ->whereIn('category', [ItemCategory::Accessory->value, ItemCategory::SparePart->value])
            ->orderBy('name')
            ->get(['name', 'unit', 'price']),
    ]);
})->name('home');
