<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 255);
            $table->enum('type', ['normale', 'rattrapage']);
            $table->string('annee_universitaire', 9)->comment('Format: 2024-2025');
            $table->tinyInteger('semestre')->unsigned();
            $table->date('date_debut');
            $table->date('date_fin');
            $table->enum('statut', ['brouillon', 'planification', 'validee', 'terminee'])->default('brouillon');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index('annee_universitaire');
            $table->index('statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_sessions');
    }
};
