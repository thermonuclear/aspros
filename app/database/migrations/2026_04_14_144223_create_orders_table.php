<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete()->comment('Reference to customer');
            $table->string('status')->default('new')->comment('Order status: new, confirmed, processing, shipped, completed, cancelled');
            $table->decimal('total_amount', 10, 2)->default(0)->comment('Total order amount');
            $table->timestamp('confirmed_at')->nullable()->comment('Timestamp when order was confirmed');
            $table->timestamp('shipped_at')->nullable()->comment('Timestamp when order was shipped');
            $table->timestamps();

            $table->index('status', 'idx_orders_status');
            $table->index('customer_id', 'idx_orders_customer_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders COMMENT = 'Customer orders'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
