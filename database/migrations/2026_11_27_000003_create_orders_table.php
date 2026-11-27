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
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('number')->unique();
            $table->string('status')->default('pending');
            $table->string('channel')->default('organic');
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('shipping', 8, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'placed_at']);
            $table->index('channel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
