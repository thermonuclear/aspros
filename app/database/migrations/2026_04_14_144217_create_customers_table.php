<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->string('name')->comment('Customer full name');
            $table->string('email')->unique()->comment('Customer email address');
            $table->string('phone')->nullable()->comment('Customer phone number');
            $table->timestamps();

            $table->index('email', 'idx_customers_email');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE customers COMMENT = 'Customers registry'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
