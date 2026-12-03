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
        Schema::disableForeignKeyConstraints();

        Schema::create('ikpi_tmps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iactivity_tmp_id')->constrained();
            $table->foreignId('indicator_id')->constrained();
            $table->string('score', 500)->index();
            $table->unique(['iactivity_tmp_id', 'indicator_id']);
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ikpi_tmps');
    }
};
