<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->enum('status_variant', ['full', 'empty', 'available']);
            $table->integer('qty_available')->default(0);
            $table->timestamps();

            $table->unique(['item_id', 'status_variant']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_stock');
    }
};
