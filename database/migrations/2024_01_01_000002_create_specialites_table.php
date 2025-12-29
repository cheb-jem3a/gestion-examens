<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('specialites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filiere_id')->constrained('filieres')->onDelete('cascade');
            $table->string('code', 20)->unique();
            $table->string('nom', 255);
            $table->tinyInteger('annee')->unsigned()->comment('1, 2, 3...');
            $table->timestamps();

            $table->index('filiere_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('specialites');
    }
};
