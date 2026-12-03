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

        Schema::create('indicators', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique()->index();
            $table->foreignId('activity_id');
            $table->string('remarks')->index()->nullable();
            $table->foreignId('metric_id');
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
        Schema::dropIfExists('indicators');
    }
};
