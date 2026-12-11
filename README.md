# CV Team Portfolio — Plataforma Web de Currículum Vitae Digital Centralizado

Proyecto Final · Programación Web · Bachillerato · 2026

## 1. Descripción general

Plataforma web que presenta de forma centralizada los currículums de los integrantes del equipo.

- **Página principal**: presentación del equipo y una tarjeta por integrante (foto, nombre y descripción breve).
- **Perfil individual**: nombre, fotografía, presentación, formación académica, cursos, habilidades técnicas, experiencia laboral y proyectos. Toda la información se obtiene dinámicamente desde la API REST.
- **Login con JWT**: cada integrante tiene su propia cuenta y administra **solo su currículum** (CRUD de formación, cursos, habilidades, experiencias, proyectos, datos del perfil y fotografía).
- No existe registro público: las cuentas se crean con un **Seeder**.

## 2. Tecnologías utilizadas

| Capa | Tecnología |
|------|------------|
| Back-End | PHP 8.4, Laravel 13 (MVC), API REST |
| Autenticación | JWT con `php-open-source-saver/jwt-auth` (blacklist para logout) |
| Base de datos | MySQL 8.4 |
| Front-End | HTML5, CSS3, JavaScript puro (Vanilla JS) + Fetch API |
| Infraestructura | Docker, Docker Compose, Apache |

## 3. Estructura del proyecto

```
cv-platform/
├── app/
│   ├── Models/                      # Modelos Eloquent (M de MVC)
│   │   ├── User.php                 #   implementa JWTSubject
│   │   ├── Perfil.php               #   1 usuario → 1 perfil
│   │   ├── Formacion.php  Curso.php  Habilidad.php  Experiencia.php  Proyecto.php
│   └── Http/Controllers/Api/        # Controladores (C de MVC)
│       ├── AuthController.php       #   login, logout, me
│       ├── PerfilController.php     #   perfiles + subida de foto
│       ├── RecursoPerfilController.php  # CRUD base + validación de propiedad
│       └── CursoController.php, HabilidadController.php, ExperienciaController.php,
│           ProyectoController.php, FormacionController.php
├── routes/api.php                   # Endpoints de la API REST
├── bootstrap/app.php                # Registro de rutas y respuestas de error JSON
├── config/auth.php                  # Guard "api" con driver jwt
├── config/jwt.php                   # TTL, blacklist, algoritmo
├── database/
│   ├── migrations/                  # Estructura de la BD
│   └── seeders/                     # Integrantes iniciales + datos de prueba
├── public/                          # Front-End (V de MVC: vistas estáticas que consumen la API)
│   ├── index.html  perfil.html  login.html  admin.html
│   ├── css/styles.css
│   ├── js/api.js                    # fetch, token JWT, localStorage, navbar
│   ├── js/home.js  perfil.js  login.js  admin.js
│   └── img/                         # Avatares por defecto
├── docker/entrypoint.sh             # Arranque: claves, espera BD, migraciones, seeder
├── scripts/probar-api.sh            # Prueba automática de la API y JWT
├── Dockerfile
├── compose.yaml
└── .env.example
```

## 4. Base de datos seleccionada: MySQL

Elegimos **MySQL 8.4** porque es un motor relacional robusto y muy usado en la industria. Además, se integra de forma nativa con Laravel y se ejecuta como un **contenedor independiente**, con sus datos en un volumen Docker (`mysql_data`).

Modelo relacional:

```
users 1 ── 1 perfiles 1 ──┬── N formaciones
                          ├── N cursos
                          ├── N habilidades
                          ├── N experiencias
                          └── N proyectos
```

- `perfiles.user_id` es FK única hacia `users` (relación 1:1).
- Cada tabla hija tiene `perfil_id` como FK hacia `perfiles`, con `ON DELETE CASCADE`.
- Las contraseñas se guardan con **bcrypt** (cast `hashed` del modelo `User`).

## 5. Construir y ejecutar con Docker

Requisito: solo **Docker** y **Docker Compose**. No hace falta PHP, Composer ni Laravel en el equipo.

```bash
git clone <URL-del-repositorio> cv-platform
cd cv-platform
docker compose up -d --build
```

Abrir **http://localhost:8000**.

Al iniciar, el contenedor `app`:

1. crea `.env` desde `.env.example` y genera `APP_KEY` y `JWT_SECRET` si no existen;
2. espera a que MySQL esté listo (healthcheck);
3. ejecuta `php artisan migrate --force` (solo aplica migraciones pendientes);
4. ejecuta el seeder, que **solo inserta datos si la tabla `users` está vacía**. Así, reiniciar los contenedores no borra ni duplica información.

Comandos útiles:

```bash
docker compose ps                 # estado de los servicios
docker compose logs -f app        # logs de Laravel/Apache
docker compose restart            # reiniciar: los datos se conservan
docker compose down               # detener (los volúmenes se conservan)
docker compose down -v            # detener y BORRAR la base de datos (reinicio desde cero)
docker compose exec db mysql -ucv_user -pcv_password cv_platform   # consola MySQL
```

Para usar otro puerto: `APP_PORT=8080 docker compose up -d`.

### Demostrar la persistencia

1. Inicia sesión y crea un curso.
2. Ejecuta `docker compose restart` (o `docker compose down` seguido de `docker compose up -d`).
3. Recarga la página: el curso sigue ahí.

## 6. Credenciales de los usuarios de prueba

| Integrante | Email | Contraseña |
|------------|-------|------------|
| Mickechny Charles | `mickechny@cvteam.test` | `Mickechny2026!` |
| Felipe Gonzalez | `felipe@cvteam.test` | `Felipe2026!` |

> Son credenciales **solo de prueba**, creadas por `database/seeders/IntegrantesSeeder.php`.

## 7. Endpoints principales de la API REST

Base: `http://localhost:8000/api`. Todas las respuestas están en JSON.

| Método | Endpoint | Auth | Descripción |
|--------|----------|:----:|-------------|
| POST | `/login` | – | Autentica y devuelve el JWT |
| POST | `/logout` | JWT | Cierra sesión e invalida el token (blacklist) |
| GET | `/me` | JWT | Usuario autenticado y su perfil |
| GET | `/perfiles` | – | Perfiles públicos (tarjetas) |
| GET | `/perfiles/{id}` | – | Currículum completo con todas sus relaciones |
| PUT | `/perfiles/{id}` | JWT | Actualiza el perfil **propio** |
| POST | `/perfiles/{id}/foto` | JWT | Sube la fotografía del perfil propio (multipart) |
| GET | `/cursos?perfil_id={id}` | – | Lista cursos (filtro opcional por perfil) |
| GET | `/cursos/{id}` | – | Detalle de un curso |
| POST | `/cursos` | JWT | Crea un curso en el perfil propio |
| PUT | `/cursos/{id}` | JWT | Actualiza un curso propio |
| DELETE | `/cursos/{id}` | JWT | Elimina un curso propio |

Los mismos 5 endpoints existen para **`/habilidades`**, **`/experiencias`**, **`/proyectos`** y **`/formaciones`**.

Códigos de respuesta: `200/201` éxito · `401` sin token, token inválido o expirado · `403` el recurso pertenece a otro integrante · `404` no existe · `422` error de validación.

### Seguridad

- Las rutas de escritura están dentro de `Route::middleware('auth:api')` (guard JWT).
- El `perfil_id` **nunca se toma del cuerpo de la petición**: se obtiene del usuario del token.
- En `update`/`destroy` el back-end compara el dueño del recurso con el usuario autenticado y responde **403** si no coinciden. No depende de las restricciones del front-end.
- El token expira en `JWT_TTL` minutos (60 por defecto).
- Con `logout` el token queda en la blacklist y deja de ser válido.
- En `localStorage` solo se guarda el token y datos públicos del usuario; nunca la contraseña.

## 8. Cómo probar la autenticación JWT

### Opción A: script automático (18 pruebas)

Requiere `curl` y `python3` en el equipo desde donde se ejecuta.

```bash
./scripts/probar-api.sh http://localhost:8000
```

El script verifica login, `/me`, el CRUD, los errores 422 y 403 al intentar modificar datos de otro integrante, el logout y el rechazo (401) del token invalidado.

### Opción B: manual con curl

```bash
# 1. Login → copiar access_token
curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"mickechny@cvteam.test","password":"Mickechny2026!"}'

TOKEN="pega_aqui_el_token"

# 2. Ruta protegida
curl -s http://localhost:8000/api/me -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"

# 3. Crear un curso propio
curl -s -X POST http://localhost:8000/api/cursos \
  -H "Content-Type: application/json" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"nombre":"Curso de prueba","horas":10}'

# 4. Intentar editar el perfil de otro integrante → 403
curl -s -X PUT http://localhost:8000/api/perfiles/2 \
  -H "Content-Type: application/json" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"nombre_completo":"hack"}'

# 5. Logout y reutilizar el token → 401
curl -s -X POST http://localhost:8000/api/logout -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
curl -s http://localhost:8000/api/me -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

### Token expirado

Para demostrar la expiración, levanta la app con un TTL de 1 minuto:

```bash
JWT_TTL=1 docker compose up -d
```

Inicia sesión, espera más de 60 segundos y vuelve a llamar a `/api/me`: la respuesta será **401**. En la interfaz, el panel redirige al login con el aviso “Tu sesión expiró”.

### Opción C: desde la interfaz

Inicia sesión en `/login.html`. En las DevTools, en **Application → Local Storage**, verás `cv_token`. En **Network**, cada petición protegida lleva la cabecera `Authorization: Bearer …`.

## Publicación en internet (Google Compute Engine)

El sitio público corre en una VM Linux con la misma configuración Docker, más:

- `compose.prod.yaml`: agrega **Caddy** (HTTPS automático con Let's Encrypt), deja MySQL sin exponer a internet y ajusta MySQL para 1 GB de RAM.
- `scripts/servidor-setup.sh`: instala Docker, crea swap, clona el repositorio y genera un `.env` del servidor con claves y **contraseñas distintas a las de prueba**. Luego levanta todo.

En la VM:

```bash
curl -fsSL https://raw.githubusercontent.com/Fexxerx/cv-platform/main/scripts/servidor-setup.sh | bash
```

Volver a ejecutar el script actualiza el código desde GitHub y reconstruye sin borrar datos. Las credenciales del servidor público no se publican: están en `~/cv-platform/.env` dentro de la VM.

## Declaración de uso de Inteligencia Artificial

Usamos **Claude (Anthropic), a través de Claude Code**, como apoyo para:

- generar la estructura inicial del proyecto, los modelos, controladores, migraciones y seeders de Laravel;
- generar el Front-End en HTML, CSS y JavaScript;
- elaborar la configuración de Docker (Dockerfile, compose y entrypoint);
- redactar esta documentación y el script de pruebas de la API.

Todo el código generado fue revisado, probado y comprendido por el equipo. Cada integrante puede explicar las decisiones técnicas de cualquier parte del proyecto.
