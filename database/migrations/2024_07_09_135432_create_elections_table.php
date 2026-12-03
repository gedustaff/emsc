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

        Schema::create('elections', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique()->index();
            $table->foreignId('election_type_id')->constrained();
            $table->date('election_date')->index();
            $table->boolean('status')->index()->default(1);
            $table->nullableMorphs('electionable');
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('elections');
    }
};
