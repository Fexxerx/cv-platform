<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Crea las cuentas del equipo con su perfil y datos de ejemplo.
 * Las contraseñas se guardan con hash bcrypt (cast 'hashed' del modelo User).
 * Los datos son de prueba: cada integrante los reemplaza desde el panel.
 */
class IntegrantesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach ($this->integrantes() as $i) {
                $user = User::create([
                    'name' => $i['perfil']['nombre_completo'],
                    'email' => $i['email'],
                    'password' => $i['password'],
                ]);

                $perfil = $user->perfil()->create($i['perfil']);

                $perfil->formaciones()->createMany($i['formaciones']);
                $perfil->cursos()->createMany($i['cursos']);
                $perfil->habilidades()->createMany($i['habilidades']);
                $perfil->experiencias()->createMany($i['experiencias']);
                $perfil->proyectos()->createMany($i['proyectos']);
            }
        });
    }

    /**
     * Contraseña inicial: usa la variable de entorno si existe (por ejemplo en
     * el servidor público) y si no, la contraseña de prueba documentada en el README.
     */
    private function clave(string $variable, string $porDefecto): string
    {
        return getenv($variable) ?: $porDefecto;
    }

    private function integrantes(): array
    {
        return [
            [
                'email' => 'mickechny@cvteam.test',
                'password' => $this->clave('SEED_PASSWORD_MICKECHNY', 'Mickechny2026!'),
                'perfil' => [
                    'nombre_completo' => 'Mickechny Charles',
                    'titulo' => 'Desarrollador Back-End',
                    'resumen' => 'Estudiante de Programación enfocado en APIs REST con Laravel y bases de datos relacionales.',
                    'descripcion' => "Me apasiona diseñar servicios web robustos y seguros. En este proyecto lideré el modelo de datos y la persistencia con MySQL.\n\nBusco seguir creciendo en arquitectura de software y DevOps.",
                    'foto' => '/img/integrante-1.svg',
                    'email_contacto' => 'mickechny@cvteam.test',
                    'ubicacion' => 'Chile',
                    'github' => 'https://github.com/',
                ],
                'formaciones' => [
                    ['institucion' => 'Bachillerato en Ciencias', 'titulo' => 'Programación Web', 'fecha_inicio' => '2025-03-01', 'fecha_fin' => null, 'descripcion' => 'Formación en desarrollo web, bases de datos y fundamentos de programación.'],
                ],
                'cursos' => [
                    ['nombre' => 'Laravel desde cero', 'institucion' => 'Plataforma online', 'fecha' => '2026-05-10', 'horas' => 30],
                    ['nombre' => 'Docker para desarrolladores', 'institucion' => 'Plataforma online', 'fecha' => '2026-08-20', 'horas' => 12],
                ],
                'habilidades' => [
                    ['nombre' => 'PHP / Laravel', 'categoria' => 'Back-End', 'nivel' => 4],
                    ['nombre' => 'MySQL', 'categoria' => 'Base de datos', 'nivel' => 4],
                    ['nombre' => 'Docker', 'categoria' => 'DevOps', 'nivel' => 3],
                    ['nombre' => 'Linux', 'categoria' => 'Sistemas', 'nivel' => 4],
                ],
                'experiencias' => [
                    ['cargo' => 'Soporte técnico (práctica)', 'empresa' => 'Empresa de ejemplo', 'fecha_inicio' => '2025-01-06', 'fecha_fin' => '2025-02-28', 'descripcion' => 'Mantención de equipos y apoyo a usuarios.'],
                ],
                'proyectos' => [
                    ['nombre' => 'Plataforma CV Digital', 'descripcion' => 'Portafolio centralizado del equipo con API REST y JWT.', 'tecnologias' => 'Laravel, MySQL, Docker, JavaScript'],
                ],
            ],
            [
                'email' => 'felipe@cvteam.test',
                'password' => $this->clave('SEED_PASSWORD_FELIPE', 'Felipe2026!'),
                'perfil' => [
                    'nombre_completo' => 'Felipe Gonzalez',
                    'titulo' => 'Desarrollador Full Stack',
                    'resumen' => 'Interesado en arquitectura MVC, autenticación y buenas prácticas en APIs.',
                    'descripcion' => 'Disfruto conectar el Front-End con el Back-End de forma segura. En este proyecto trabajé la API REST, los controladores y la autenticación JWT.',
                    'foto' => '/img/integrante-2.svg',
                    'email_contacto' => 'felipe@cvteam.test',
                    'ubicacion' => 'Chile',
                    'github' => 'https://github.com/',
                ],
                'formaciones' => [
                    ['institucion' => 'Bachillerato en Ciencias', 'titulo' => 'Programación Web', 'fecha_inicio' => '2025-03-01', 'fecha_fin' => null, 'descripcion' => null],
                ],
                'cursos' => [
                    ['nombre' => 'APIs REST con PHP', 'institucion' => 'Plataforma online', 'fecha' => '2026-04-02', 'horas' => 20],
                    ['nombre' => 'Git y GitHub', 'institucion' => 'Plataforma online', 'fecha' => '2026-02-15', 'horas' => 8],
                ],
                'habilidades' => [
                    ['nombre' => 'Laravel', 'categoria' => 'Back-End', 'nivel' => 4],
                    ['nombre' => 'JWT / Seguridad', 'categoria' => 'Back-End', 'nivel' => 3],
                    ['nombre' => 'JavaScript', 'categoria' => 'Front-End', 'nivel' => 3],
                    ['nombre' => 'Git', 'categoria' => 'Herramientas', 'nivel' => 4],
                ],
                'experiencias' => [],
                'proyectos' => [
                    ['nombre' => 'API de tareas', 'descripcion' => 'API REST con autenticación por token para gestionar tareas.', 'tecnologias' => 'PHP, Laravel, SQLite'],
                ],
            ],
        ];
    }
}
