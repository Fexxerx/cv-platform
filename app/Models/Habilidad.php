<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Habilidad extends Model
{
    protected $table = 'habilidades';

    // perfil_id NO es asignable masivamente: lo fija el controlador
    // a partir del usuario autenticado.
    protected $fillable = ['nombre', 'categoria', 'nivel'];

    protected function casts(): array
    {
        return ['nivel' => 'integer'];
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(Perfil::class);
    }
}
