<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->string('name')->comment('Product name');
            $table->string('sku')->unique()->comment('Stock keeping unit (unique identifier)');
            $table->decimal('price', 10, 2)->comment('Product price');
            $table->unsignedInteger('stock_quantity')->default(0)->comment('Available stock quantity');
            $table->string('category')->comment('Product category');
            $table->timestamps();

            $table->index('category', 'idx_products_category');
            $table->index(['name', 'sku'], 'idx_products_search');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE products COMMENT = 'Products catalog'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
