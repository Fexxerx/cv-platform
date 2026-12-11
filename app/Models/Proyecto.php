<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Proyecto extends Model
{
    protected $table = 'proyectos';

    // perfil_id NO es asignable masivamente: lo fija el controlador
    // a partir del usuario autenticado.
    protected $fillable = ['nombre', 'descripcion', 'tecnologias', 'url_repositorio', 'url_demo'];

    protected function casts(): array
    {
        return [];
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(Perfil::class);
    }
}
