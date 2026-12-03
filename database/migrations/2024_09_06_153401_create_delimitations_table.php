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

        Schema::create('delimitations', function (Blueprint $table) {
            $table->id();
            $table->string('state')->index();
            $table->foreignId('state_id')->constrained();
            $table->string('lga')->index();
            $table->foreignId('lga_id')->constrained();
            $table->string('reg_area_name')->index();
            $table->string('poll_unit_name', 500)->index();
            $table->string('delimitation_code')->index();
            $table->unsignedInteger('voters')->index();
            $table->boolean('in_idp_camp')->index()->default(0);
            $table->boolean('in_difficult_terrain')->index()->default(0);
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delimitations');
    }
};
