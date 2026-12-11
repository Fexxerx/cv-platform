<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Curso extends Model
{
    protected $table = 'cursos';

    // perfil_id NO es asignable masivamente: lo fija el controlador
    // a partir del usuario autenticado.
    protected $fillable = ['nombre', 'institucion', 'fecha', 'horas', 'url_certificado'];

    protected function casts(): array
    {
        return ['fecha' => 'date:Y-m-d', 'horas' => 'integer'];
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(Perfil::class);
    }
}
