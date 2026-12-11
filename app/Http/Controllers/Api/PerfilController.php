<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Perfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PerfilController extends Controller
{
    /** GET /api/perfiles — listado público (datos para las tarjetas del inicio). */
    public function index(): JsonResponse
    {
        $perfiles = Perfil::query()
            ->select('id', 'user_id', 'nombre_completo', 'titulo', 'resumen', 'foto')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $perfiles]);
    }

    /** GET /api/perfiles/{id} — currículum completo de un integrante. */
    public function show(Perfil $perfil): JsonResponse
    {
        $perfil->load(['formaciones', 'cursos', 'habilidades', 'experiencias', 'proyectos']);

        return response()->json(['data' => $perfil]);
    }

    /** PUT /api/perfiles/{id} — actualiza el perfil propio. */
    public function update(Request $request, Perfil $perfil): JsonResponse
    {
        $this->verificarPropietario($perfil);

        $datos = $request->validate([
            'nombre_completo' => ['required', 'string', 'max:255'],
            'titulo' => ['nullable', 'string', 'max:255'],
            'resumen' => ['nullable', 'string', 'max:300'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'email_contacto' => ['nullable', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'ubicacion' => ['nullable', 'string', 'max:255'],
            'linkedin' => ['nullable', 'url', 'max:255'],
            'github' => ['nullable', 'url', 'max:255'],
        ]);

        $perfil->update($datos);

        return response()->json(['message' => 'Perfil actualizado.', 'data' => $perfil]);
    }

    /** POST /api/perfiles/{id}/foto — sube la fotografía del perfil propio. */
    public function subirFoto(Request $request, Perfil $perfil): JsonResponse
    {
        $this->verificarPropietario($perfil);

        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        // Borra la foto anterior si fue subida (no si es una imagen del seeder).
        if ($perfil->foto && str_starts_with($perfil->foto, '/storage/')) {
            Storage::disk('public')->delete(substr($perfil->foto, strlen('/storage/')));
        }

        $ruta = $request->file('foto')->store('fotos', 'public');
        $perfil->update(['foto' => '/storage/'.$ruta]);

        return response()->json(['message' => 'Fotografía actualizada.', 'data' => $perfil]);
    }

    /** El back-end valida la propiedad: nunca confía solo en el front-end. */
    private function verificarPropietario(Perfil $perfil): void
    {
        abort_if(
            $perfil->user_id !== auth('api')->id(),
            403,
            'No tienes permiso para modificar el perfil de otro integrante.'
        );
    }
}
