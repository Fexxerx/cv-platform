<?php

namespace App\Http\Controllers\Api;

use App\Models\Curso;

class CursoController extends RecursoPerfilController
{
    protected string $modelo = Curso::class;

    protected string $nombre = 'Curso';

    protected function reglas(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'institucion' => ['nullable', 'string', 'max:255'],
            'fecha' => ['nullable', 'date'],
            'horas' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'url_certificado' => ['nullable', 'url', 'max:255'],
        ];
    }
}
