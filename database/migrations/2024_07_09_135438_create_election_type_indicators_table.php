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

        Schema::create('election_type_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_type_id')->constrained();
            $table->foreignId('indicator_id')->constrained();
            $table->boolean('status')->index()->default(1);
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('election_type_indicators');
    }
};
