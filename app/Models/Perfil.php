<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Perfil profesional (currículum) de un integrante.
 */
class Perfil extends Model
{
    protected $table = 'perfiles';

    protected $fillable = [
        'nombre_completo', 'titulo', 'resumen', 'descripcion', 'foto',
        'email_contacto', 'telefono', 'ubicacion', 'linkedin', 'github',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formaciones(): HasMany
    {
        return $this->hasMany(Formacion::class)->orderByDesc('fecha_inicio');
    }

    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class)->orderByDesc('fecha');
    }

    public function habilidades(): HasMany
    {
        return $this->hasMany(Habilidad::class)->orderByDesc('nivel');
    }

    public function experiencias(): HasMany
    {
        return $this->hasMany(Experiencia::class)->orderByDesc('fecha_inicio');
    }

    public function proyectos(): HasMany
    {
        return $this->hasMany(Proyecto::class)->latest();
    }
}
