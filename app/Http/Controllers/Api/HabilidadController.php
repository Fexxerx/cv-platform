<?php

namespace App\Http\Controllers\Api;

use App\Models\Habilidad;

class HabilidadController extends RecursoPerfilController
{
    protected string $modelo = Habilidad::class;

    protected string $nombre = 'Habilidad';

    protected function reglas(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'nivel' => ['required', 'integer', 'between:1,5'],
        ];
    }
}
