# Documento técnico — CV Team Portfolio

**Proyecto Final · Programación Web · Bachillerato · Diciembre 2026**
Integrantes: Mickechny Charles · Felipe Gonzalez

## 1. Arquitectura

Aplicación **cliente-servidor** en dos contenedores Docker:

```
Navegador (HTML/CSS/JS)  ──fetch + JSON + Bearer JWT──▶  app: Apache + PHP 8.4 + Laravel 13  ──PDO──▶  db: MySQL 8.4
        ▲                                                   │  /            → public/*.html (Front-End)
        └────────────── respuestas JSON ────────────────────┘  /api/*       → routes/api.php (API REST)
```

- **Modelo**: clases Eloquent en `app/Models` que representan las tablas y sus relaciones.
- **Controlador**: `app/Http/Controllers/Api`, con la lógica de negocio, la validación (`$request->validate`) y las respuestas JSON. `RecursoPerfilController` concentra el CRUD común y la verificación de propiedad. Cada entidad hereda de él y define solo su modelo y sus reglas.
- **Vista**: páginas estáticas en `public/` que piden los datos a la API con `fetch()` y los dibujan con JavaScript puro.
- **Rutas**: `routes/api.php` separa los endpoints públicos (GET) de los protegidos (`auth:api`).

## 2. Modelo de datos

| Tabla | Campos principales | Relación |
|-------|--------------------|----------|
| users | name, email (único), password (bcrypt) | 1:1 con perfiles |
| perfiles | user_id (FK único), nombre_completo, titulo, resumen, descripcion, foto, contacto | 1:N con las tablas siguientes |
| formaciones | perfil_id, institucion, titulo, fecha_inicio, fecha_fin | N:1 perfiles |
| cursos | perfil_id, nombre, institucion, fecha, horas, url_certificado | N:1 perfiles |
| habilidades | perfil_id, nombre, categoria, nivel (1–5) | N:1 perfiles |
| experiencias | perfil_id, cargo, empresa, fecha_inicio, fecha_fin | N:1 perfiles |
| proyectos | perfil_id, nombre, descripcion, tecnologias, urls | N:1 perfiles |

Todas las FK usan `ON DELETE CASCADE`. La estructura se crea con migraciones (`database/migrations`). Los tres usuarios se crean con `IntegrantesSeeder`, que solo se ejecuta si `users` está vacía.

## 3. Endpoints principales

| Método | Endpoint | Protección |
|--------|----------|-----------|
| POST | /api/login · /api/logout | público · JWT |
| GET | /api/me | JWT |
| GET | /api/perfiles · /api/perfiles/{id} | público |
| PUT | /api/perfiles/{id} · POST /api/perfiles/{id}/foto | JWT + dueño |
| GET | /api/{recurso} · /api/{recurso}/{id} | público |
| POST · PUT · DELETE | /api/{recurso} · /api/{recurso}/{id} | JWT + dueño |

`{recurso}` puede ser `cursos`, `habilidades`, `experiencias`, `proyectos` o `formaciones`.

## 4. Autenticación JWT

1. `POST /api/login`: Laravel compara la contraseña con el hash bcrypt (`auth('api')->attempt`). Si es correcta, emite un JWT firmado con HS256, que incluye `sub` (id del usuario), `exp` (expiración, 60 min por defecto) y `jti`.
2. El front-end guarda el token en `localStorage` (`cv_token`) y lo envía en la cabecera `Authorization: Bearer <token>`.
3. El middleware `auth:api` valida la firma y la expiración. Si el token es inválido o expiró, responde **401**.
4. Los controladores obtienen el usuario desde el token. El `perfil_id` nunca se acepta desde el cliente. Si el recurso pertenece a otro integrante, responden **403**.
5. `POST /api/logout` agrega el `jti` del token a la **blacklist**, guardada en el caché de base de datos. El token deja de servir aunque aún no haya expirado, y el front-end borra el token de `localStorage`.

## 5. Ejecución con Docker

- `Dockerfile` multi-etapa: (1) la imagen `composer` instala las dependencias; (2) la imagen `php:8.4-apache` lleva `pdo_mysql`, `mod_rewrite` y DocumentRoot en `/public`.
- `compose.yaml`: el servicio `app` (puerto 8000) depende del servicio `db` (MySQL), que tiene un healthcheck. Usa dos volúmenes con nombre: `mysql_data` para los datos y `uploads` para las fotos.
- `docker/entrypoint.sh`: genera `APP_KEY` y `JWT_SECRET`, espera a MySQL, ejecuta `migrate --force` y el seeder idempotente, y luego inicia Apache.

```bash
docker compose up -d --build     # construir y levantar → http://localhost:8000
docker compose restart           # los datos persisten
```
