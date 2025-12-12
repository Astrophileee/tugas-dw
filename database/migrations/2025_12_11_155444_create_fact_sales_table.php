<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('mysql_dw')->create('fact_sales', function (Blueprint $table) {
            $table->id('fact_id');
            $table->unsignedBigInteger('time_key');
            $table->unsignedBigInteger('product_key');
            $table->unsignedBigInteger('consumer_key')->nullable();

            $table->string('transaction_number');
            $table->unsignedBigInteger('transaction_id'); // id transaksi asli

            $table->integer('qty');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('total_price', 15, 2); // dari detail_transactions.total_price
            $table->timestamps();

            // index
            $table->index('time_key');
            $table->index('product_key');
            $table->index('consumer_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_sales');
    }
};
