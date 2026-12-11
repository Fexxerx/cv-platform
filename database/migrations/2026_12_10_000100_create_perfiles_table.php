<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un usuario tiene exactamente un perfil (relación 1:1).
        Schema::create('perfiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nombre_completo');
            $table->string('titulo')->nullable();          // Ej: "Desarrollador Full Stack"
            $table->string('resumen', 300)->nullable();    // Descripción breve (tarjeta del inicio)
            $table->text('descripcion')->nullable();       // Presentación profesional completa
            $table->string('foto')->nullable();            // Ruta o URL de la fotografía
            $table->string('email_contacto')->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('ubicacion')->nullable();
            $table->string('linkedin')->nullable();
            $table->string('github')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perfiles');
    }
};
