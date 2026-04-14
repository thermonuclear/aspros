<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_exports', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete()->comment('Reference to order');
            $table->string('status')->default('pending')->comment('Export status: pending, success, failed');
            $table->json('payload')->nullable()->comment('Exported payload snapshot');
            $table->unsignedTinyInteger('attempts')->default(0)->comment('Number of export attempts');
            $table->timestamp('exported_at')->nullable()->comment('Timestamp of successful export');
            $table->timestamp('failed_at')->nullable()->comment('Timestamp of last failure');
            $table->text('error_message')->nullable()->comment('Last error message');
            $table->timestamps();

            $table->index('order_id', 'idx_order_exports_order_id');
            $table->index('status', 'idx_order_exports_status');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE order_exports COMMENT = 'Order export tracking to external systems'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_exports');
    }
};
