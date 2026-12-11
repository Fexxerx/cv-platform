<?php

namespace App\Http\Controllers\Api;

use App\Models\Formacion;

class FormacionController extends RecursoPerfilController
{
    protected string $modelo = Formacion::class;

    protected string $nombre = 'Registro de formación';

    protected function reglas(): array
    {
        return [
            'institucion' => ['required', 'string', 'max:255'],
            'titulo' => ['required', 'string', 'max:255'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
