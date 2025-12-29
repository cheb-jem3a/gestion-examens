<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('salles', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100);
            $table->string('batiment', 100)->nullable();
            $table->integer('capacite')->unsigned();
            $table->enum('type', ['amphitheatre', 'salle_td', 'salle_tp', 'autre'])->default('salle_td');
            $table->json('equipements')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['nom', 'batiment']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salles');
    }
};
