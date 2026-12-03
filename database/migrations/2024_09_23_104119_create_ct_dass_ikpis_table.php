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

        Schema::create('ct_dass_ikpis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained();
            $table->foreignId('activity_id')->constrained();
            $table->foreignId('indicator_id')->constrained();
            $table->string('ct_dass_def')->index();
            $table->string('ra_code');
            $table->foreign('ra_code')->references('code')->on('ras');
            $table->string('score', 500)->index();
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ct_dass_ikpis');
    }
};
