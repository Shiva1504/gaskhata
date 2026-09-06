<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

/**
 * Ensure a single active cylinder item exists (the one Item::defaultCylinder() returns).
 */
function cylinderItem(): \App\Models\Item
{
    return \App\Models\Item::defaultCylinder()
        ?? \App\Models\Item::factory()->cylinder()->create();
}
