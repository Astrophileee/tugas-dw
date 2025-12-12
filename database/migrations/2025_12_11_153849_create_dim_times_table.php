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
        Schema::connection('mysql_dw')->create('dim_times', function (Blueprint $table) {
            $table->id('time_key'); // surrogate key
            $table->date('date')->unique();
            $table->unsignedTinyInteger('day');
            $table->unsignedTinyInteger('month');
            $table->string('month_name', 20);
            $table->unsignedSmallInteger('year');
            $table->string('day_name', 20);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dim_times');
    }
};
