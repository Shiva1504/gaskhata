<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('customers')->restrictOnDelete();
            $table->unsignedInteger('no_of_cylinders');
            $table->decimal('amount', 10, 2);
            $table->foreignId('deposit_rate_id')->nullable()
                ->constrained('deposit_rate_history')->nullOnDelete();
            $table->enum('type', ['deposit', 'refund'])->default('deposit');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposits');
    }
};
