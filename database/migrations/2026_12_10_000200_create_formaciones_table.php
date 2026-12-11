<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un perfil tiene muchos registros de "formaciones" (relación 1:N).
        Schema::create('formaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perfil_id')->constrained('perfiles')->cascadeOnDelete();
            $table->string('institucion');
            $table->string('titulo');
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();        // null = en curso
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formaciones');
    }
};
