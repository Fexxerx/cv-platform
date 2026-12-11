<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un perfil tiene muchos registros de "habilidades" (relación 1:N).
        Schema::create('habilidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perfil_id')->constrained('perfiles')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('categoria')->nullable();      // Ej: Front-End, Back-End, Base de datos
            $table->unsignedTinyInteger('nivel')->default(3); // 1 a 5
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habilidades');
    }
};
