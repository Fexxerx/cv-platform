<?php

namespace App\Http\Controllers\Api;

use App\Models\Proyecto;

class ProyectoController extends RecursoPerfilController
{
    protected string $modelo = Proyecto::class;

    protected string $nombre = 'Proyecto';

    protected function reglas(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'tecnologias' => ['nullable', 'string', 'max:255'],
            'url_repositorio' => ['nullable', 'url', 'max:255'],
            'url_demo' => ['nullable', 'url', 'max:255'],
        ];
    }
}
