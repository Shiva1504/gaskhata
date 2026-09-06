<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('customers')->restrictOnDelete();
            $table->unsignedInteger('qty');
            $table->decimal('amount', 10, 2);
            $table->foreignId('cylinder_price_id')->nullable()
                ->constrained('cylinder_price_history')->nullOnDelete();
            $table->date('order_date');
            $table->enum('status', ['pending', 'delivered', 'cancelled'])->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('order_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
