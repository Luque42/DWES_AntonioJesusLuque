# API City — UD7 API-Rest (S2)

API REST en Laravel para la gestión de ciudades (`City`) utilizando **Form Requests** (`CityRequest`), **API Resources** (`CityResource`), **Factories** y **Seeders**.

## 1. Instalación de la API y Sanctum

```bash
php artisan install:api
```

Este comando instala `laravel/sanctum`, registra `routes/api.php` en `bootstrap/app.php` y publica la migración `create_personal_access_tokens_table`.

En `app/Models/User.php` se añade el trait `HasApiTokens`:

```php
use Laravel\Sanctum\HasApiTokens;

use HasApiTokens, HasFactory, Notifiable;
```

## 2. Base de datos, Modelo `City` y Migración

La aplicación utiliza SQLite (`.env` con `DB_CONNECTION=sqlite`).

- **Migración** (`database/migrations/2026_11_25_132125_create_cities_table.php`):
  - `id`
  - `name` (`string`, máx. 255)
  - `population` (`unsignedInteger`, por defecto `0`)
  - `postalcode` (`string`, máx. 10, `nullable`)
  - `timestamps`
- **Modelo** (`app/Models/City.php`):
  - `protected $guarded = [];` para permitir asignación masiva.
  - `protected $hidden = ['created_at', 'updated_at'];` para ocultar las marcas de tiempo al serializar el modelo directamente.

## 3. Rutas API (`routes/api.php`)

La ruta por defecto con middleware `auth:sanctum` queda comentada para mantener la API pública durante la práctica, y se registra el recurso:

```php
Route::resource('city', CityController::class);
```

Comprobación de rutas:

```bash
php artisan route:list
```

## 4. Validación con Custom Request (`CityRequest`)

Ubicado en `app/Http/Requests/CityRequest.php`:

- `authorize()`: devuelve `true`.
- `rules()`:
  - `'name' => 'required|string|min:2|max:255'`
  - `'population' => 'required|integer|min:0'`
  - `'postalcode' => 'nullable|string|max:10'`

## 5. Controlador y API Resource (`CityController` y `CityResource`)

- `app/Http/Resources/CityResource.php`: transforma la salida JSON devolviendo `id`, `name` (`'City: ' . $this->name`), `population`, `postalcode` y el campo didáctico `example`.
- `app/Http/Controllers/CityController.php`:
  - `GET /api/city` (`index`): devuelve `CityResource::collection(City::all())`.
  - `POST /api/city` (`store`): valida con `CityRequest`, crea la ciudad y devuelve `201` con `new CityResource($city)`.
  - `GET /api/city/{city}` (`show`): busca la ciudad por ID y la devuelve (`200`), o `404` si no existe.
  - `PUT/PATCH /api/city/{city}` (`update`): valida con `CityRequest`, actualiza la ciudad y devuelve `200` con `new CityResource($city)` (o `404` si no existe).
  - `DELETE /api/city/{city}` (`destroy`): elimina la ciudad si existe y devuelve `['success' => true]` (`200`).

## 6. Ampliación: Factory y Seeder (10 ciudades)

- **Factory** (`database/factories/CityFactory.php`): define datos de prueba para `name`, `population` y `postalcode`.
- **Seeder** (`database/seeders/CitySeeder.php`): utiliza `CityFactory` para insertar de forma idempotente 10 ciudades españolas (Córdoba, Sevilla, Málaga, Granada, Cádiz, Madrid, Barcelona, Valencia, Bilbao y Toledo).
- **DatabaseSeeder** (`database/seeders/DatabaseSeeder.php`): invoca `CitySeeder`.

Ejecución del seeder:

```bash
php artisan db:seed
```

## 7. Pruebas de endpoints (Thunder Client / Postman)

Arrancar el servidor:

```bash
php artisan serve
```

- **Listar ciudades**: `GET http://localhost:8000/api/city`
- **Crear ciudad**: `POST http://localhost:8000/api/city`
  ```json
  {
    "name": "Córdoba",
    "population": 326039,
    "postalcode": "14001"
  }
  ```
- **Ver ciudad**: `GET http://localhost:8000/api/city/1`
- **Actualizar ciudad**: `PUT http://localhost:8000/api/city/1`
  ```json
  {
    "name": "Córdoba",
    "population": 328000,
    "postalcode": "14001"
  }
  ```
- **Eliminar ciudad**: `DELETE http://localhost:8000/api/city/1`

## 8. Tests automatizados

```bash
php artisan test
```
