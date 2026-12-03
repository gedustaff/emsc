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

        Schema::create('pu_stats', function (Blueprint $table) {
            $table->id();
            $table->string('state')->index();
            $table->foreignId('state_id')->constrained();
            $table->foreignId('lga_id')->constrained();
            $table->string('geozone')->index();
            $table->double('avg_pop_2022');
            $table->unsignedInteger('ras')->index();
            $table->unsignedInteger('pus')->index();
            $table->unsignedInteger('delimitation')->index();
            $table->unsignedInteger('voters')->index();
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pu_stats');
    }
};
