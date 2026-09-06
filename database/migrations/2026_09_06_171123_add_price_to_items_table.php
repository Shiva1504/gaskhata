<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            // Selling price for non-cylinder items. Cylinder items are priced
            // from cylinder_price_history instead, so this stays null for them.
            $table->decimal('price', 10, 2)->nullable()->after('unit');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};
