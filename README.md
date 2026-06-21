# Yanga Admin — Backend Laravel 12 + Filament 3

Sistema municipal con:

- **Panel administrativo (Filament 3)** en `/admin`
- **API REST con Sanctum** para que el frontend **Angular** consuma
- **PostgreSQL** como base de datos
- Roles: `admin`, `sistemas`, `coordinador`

---

## Módulos incluidos

| Módulo | Filament Resource | Descripción |
|---|---|---|
| Áreas Municipales | `AreaMunicipalResource` | Catálogo de áreas (Desarrollo Social, Obras Públicas, etc.) |
| Trámites | `TramiteResource` | Por área, con sus **requisitos** (informativo) |
| Requisitos | `RequisitoResource` | Listados por trámite, agrupados por categoría |
| Personas | `PersonaResource` | Ciudadanos registrados |
| Eventos | `EventoResource` | Con fechas de registro y evento, capacidad, área |
| Registros (Evento ↔ Persona) | RelationManager dentro de Evento | Status: pendiente / aceptado / observaciones / rechazado + documentos |
| Noticias | `NoticiaResource` | Imagen, texto, fecha, fecha_inicio/fin, enlace a FB/IG/TikTok, categoría |
| Usuarios | `UserResource` | admin, sistemas, coordinador |

---

## Setup local

### 1. Requisitos

- PHP 8.2+
- Composer
- PostgreSQL 13+ con extensiones `pdo_pgsql` y `pgsql` habilitadas en php
- Node.js + Yarn/NPM (para assets de Filament)

### 2. Crear la base de datos en PostgreSQL

```bash
createdb -U postgres yanga_admin
```

O desde `psql`:

```sql
CREATE DATABASE yanga_admin;
```

### 3. Instalar dependencias

```bash
composer install
```

### 4. Configurar `.env`

El archivo `.env` ya viene preconfigurado para PostgreSQL local. Ajusta `DB_USERNAME` y `DB_PASSWORD` según tu instalación.

```ini
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=yanga_admin
DB_USERNAME=postgres
DB_PASSWORD=postgres
```

### 5. Generar APP_KEY (si la borraste)

```bash
php artisan key:generate
```

### 6. Migrar y sembrar

```bash
php artisan migrate --seed
php artisan storage:link
```

### 7. Correr

```bash
php artisan serve
```

- Panel admin: http://localhost:8000/admin
- API: http://localhost:8000/api/...

---

## Usuarios sembrados

| Email | Password | Rol |
|---|---|---|
| `admin@yanga.gob.mx` | `admin12345` | admin |
| `sistemas@yanga.gob.mx` | `sistemas12345` | sistemas |

---

## API REST (para Angular)

### Endpoints públicos

```
GET  /api/areas
GET  /api/tramites?area_id=
GET  /api/tramites/{id}
GET  /api/noticias               # solo vigentes
GET  /api/noticias/{id}
GET  /api/eventos
GET  /api/eventos/{id}
POST /api/eventos/{id}/registrar # ciudadano envía persona + documentos (multipart)
```

### Autenticación (Sanctum tokens)

```
POST /api/auth/register           # body: name, email, password, password_confirmation, rol, area_id
POST /api/auth/login              # body: email, password   -> devuelve token
GET  /api/auth/me                 # header: Authorization: Bearer {token}
POST /api/auth/logout             # header: Authorization: Bearer {token}
```

### Ejemplo Angular (interceptor)

```ts
// auth.interceptor.ts
intercept(req: HttpRequest<any>, next: HttpHandler) {
  const token = localStorage.getItem('auth_token');
  if (token) {
    req = req.clone({ setHeaders: { Authorization: `Bearer ${token}` } });
  }
  return next.handle(req);
}
```

### CORS

`config/cors.php` ya permite `http://localhost:4200` (Angular dev server) y cualquier `localhost:*`. Si despliegas Angular en otro dominio, agrégalo a `allowed_origins`.

---

## Modelo de datos (resumen)

```
areas_municipales (id, nombre, descripcion, telefono, activo)
tramites          (id, nombre, descripcion, area_id, activo)
requisitos        (id, tramite_id, nombre, descripcion, categoria, orden, obligatorio)
personas          (id, nombre, apellido_paterno, apellido_materno, fecha_nacimiento, edad, sexo, curp, telefono, email, direccion)
eventos           (id, nombre, descripcion, imagen, capacidad, fecha_inicio_registro, fecha_fin_registro, fecha_inicio_evento, fecha_fin_evento, area_id, activo)
evento_persona    (id, evento_id, persona_id, status, observaciones)  -- pivot
documentos        (id, evento_persona_id, nombre, archivo, tipo)
noticias          (id, titulo, texto, imagen, fecha, fecha_inicio, fecha_fin, enlace, categoria, area_id, activo)
users             (id, name, email, password, rol, area_id)
personal_access_tokens (Sanctum)
```

En el panel de eventos, al abrir un evento puedes ver la **pestaña "Personas Registradas"** que muestra: nombre del evento, nombre del concursante, edad, sexo y los documentos que mandó esa persona — tal como lo pediste.

---

## Notas de seguridad

- Filament usa guard `web` con sesión (cookies) — login en `/admin`
- Angular usa Sanctum con **tokens Bearer** — login en `/api/auth/login`
- Ambos comparten la tabla `users` y respetan el campo `rol`
- Coordinadores solo ven trámites de su `area_id` en el panel
