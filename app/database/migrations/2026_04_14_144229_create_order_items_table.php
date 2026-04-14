<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete()->comment('Reference to order');
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete()->comment('Reference to product');
            $table->unsignedInteger('quantity')->comment('Ordered quantity');
            $table->decimal('unit_price', 10, 2)->comment('Price per unit at time of order');
            $table->decimal('total_price', 10, 2)->comment('Total price for this line item (quantity * unit_price)');
            $table->timestamps();

            $table->index('order_id', 'idx_order_items_order_id');
            $table->index('product_id', 'idx_order_items_product_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE order_items COMMENT = 'Order line items'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
