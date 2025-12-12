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
        Schema::connection('mysql_dw')->create('dim_consumers', function (Blueprint $table) {
            $table->id('consumer_key');      // surrogate key
            $table->unsignedBigInteger('consumer_id')->nullable(); // id asli di OLTP
            $table->string('name');
            $table->string('segment')->nullable(); // misal: Umum, Member, dll
            $table->string('phone_number')->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dim_consumers');
    }
};
