<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un perfil tiene muchos registros de "cursos" (relación 1:N).
        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perfil_id')->constrained('perfiles')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('institucion')->nullable();
            $table->date('fecha')->nullable();
            $table->unsignedSmallInteger('horas')->nullable();
            $table->string('url_certificado')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cursos');
    }
};
