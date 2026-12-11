<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Experiencia extends Model
{
    protected $table = 'experiencias';

    // perfil_id NO es asignable masivamente: lo fija el controlador
    // a partir del usuario autenticado.
    protected $fillable = ['cargo', 'empresa', 'fecha_inicio', 'fecha_fin', 'descripcion'];

    protected function casts(): array
    {
        return ['fecha_inicio' => 'date:Y-m-d', 'fecha_fin' => 'date:Y-m-d'];
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(Perfil::class);
    }
}
