<?php

namespace App\Http\Controllers\Api;

use App\Models\Experiencia;

class ExperienciaController extends RecursoPerfilController
{
    protected string $modelo = Experiencia::class;

    protected string $nombre = 'Experiencia';

    protected function reglas(): array
    {
        return [
            'cargo' => ['required', 'string', 'max:255'],
            'empresa' => ['required', 'string', 'max:255'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
