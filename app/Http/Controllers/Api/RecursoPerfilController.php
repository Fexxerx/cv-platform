<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Perfil;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controlador base con el CRUD común para las entidades que pertenecen
 * a un perfil (cursos, habilidades, experiencias, proyectos, formaciones).
 *
 * Cada controlador hijo solo define:
 *  - $modelo: la clase Eloquent que administra.
 *  - reglas(): las validaciones de sus campos.
 *
 * Regla de seguridad central: el perfil_id NUNCA se toma del cuerpo de la
 * petición; siempre se obtiene del usuario autenticado mediante el JWT.
 */
abstract class RecursoPerfilController extends Controller
{
    /** @var class-string<Model> */
    protected string $modelo;

    /** Nombre legible para los mensajes (ej: "Curso"). */
    protected string $nombre;

    abstract protected function reglas(): array;

    /** GET /api/{recurso}?perfil_id=1 — listado público. */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['perfil_id' => ['nullable', 'integer']]);

        $items = $this->modelo::query()
            ->when($request->filled('perfil_id'), fn ($q) => $q->where('perfil_id', $request->integer('perfil_id')))
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $items]);
    }

    /** GET /api/{recurso}/{id} — detalle público. */
    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => $this->modelo::findOrFail($id)]);
    }

    /** POST /api/{recurso} — crea un registro en el perfil del usuario autenticado. */
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate($this->reglas());

        $item = $this->perfilActual()->{$this->relacion()}()->create($datos);

        return response()->json(['message' => "{$this->nombre} creado.", 'data' => $item], 201);
    }

    /** PUT /api/{recurso}/{id} — actualiza solo si el registro es del usuario. */
    public function update(Request $request, int $id): JsonResponse
    {
        $item = $this->buscarPropio($id);
        $item->update($request->validate($this->reglas()));

        return response()->json(['message' => "{$this->nombre} actualizado.", 'data' => $item]);
    }

    /** DELETE /api/{recurso}/{id} — elimina solo si el registro es del usuario. */
    public function destroy(int $id): JsonResponse
    {
        $this->buscarPropio($id)->delete();

        return response()->json(['message' => "{$this->nombre} eliminado."]);
    }

    /** Perfil del usuario dueño del token. */
    protected function perfilActual(): Perfil
    {
        $perfil = auth('api')->user()->perfil;
        abort_if(! $perfil, 403, 'El usuario no tiene un perfil asociado.');

        return $perfil;
    }

    /** Busca el registro y verifica que pertenezca al perfil autenticado. */
    protected function buscarPropio(int $id): Model
    {
        $item = $this->modelo::findOrFail($id);

        abort_if(
            $item->perfil_id !== $this->perfilActual()->id,
            403,
            'No tienes permiso para modificar información de otro integrante.'
        );

        return $item;
    }

    /** Nombre de la relación en Perfil (ej: Curso -> "cursos"). */
    protected function relacion(): string
    {
        return (new $this->modelo)->getTable();
    }
}
