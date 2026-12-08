<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('daily_usages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('feature');
            $table->date('date');
            $table->unsignedInteger('used')->default(0);
            $table->unique(['user_id', 'feature', 'date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('daily_usages');
    }
};