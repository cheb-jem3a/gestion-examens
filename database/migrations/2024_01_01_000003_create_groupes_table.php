<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('groupes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('specialite_id')->constrained('specialites')->onDelete('cascade');
            $table->string('nom', 50);
            $table->integer('effectif')->unsigned()->default(0);
            $table->timestamps();

            $table->index('specialite_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groupes');
    }
};
