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
        Schema::connection('mysql_dw')->create('dim_products', function (Blueprint $table) {
            $table->id('product_key'); // surrogate key
            $table->unsignedBigInteger('product_id'); // id asli di OLTP (products.id)
            $table->string('code');
            $table->string('name');
            $table->string('category')->nullable();   // kalau belum ada, bisa null
            $table->string('unit')->nullable();       // pcs/botol/dll, opsional
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dim_products');
    }
};
