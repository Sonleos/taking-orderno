# Changelog

Todos los cambios relevantes de Orderno se documentan en este archivo.

El formato sigue las convenciones de [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y el versionado semántico.

---

## [1.1.1] — 2026-12-04

### Corregido

- Se corrigió el fallo `MissingAppKeyException: No application encryption key has been specified` que afectaba a 15 tests de feature.
- Se añadió una `APP_KEY` exclusiva para el entorno de testing en `phpunit.xml`, con `force="true"`, para que la suite no dependa de la clave local de `.env`.
- Se regeneró la `APP_KEY` del entorno local con `php artisan key:generate`.
- Se documentó el comportamiento en la sección de pruebas del `README.md`.

Resultado verificado:

```text
Tests:    38 passed (137 assertions)
```

No se modificó la lógica de la bitácora, los observers, la autenticación ni las migraciones.

---

## [1.1.0] — 2026-12-04

### Resumen

Se incorporó un módulo de **bitácora de actividad** para auditar automáticamente las altas, ediciones y eliminaciones de los modelos principales del negocio: `Order`, `MenuItem` y `MenuCategory`.

La mejora incluye:

- Migración y modelo `ActivityLog`.
- Enum `ActivityAction` con las acciones `creado`, `actualizado` y `eliminado`.
- Observer reutilizable registrado en `AppServiceProvider`.
- Controlador con filtro por acción y paginación.
- Panel visual `/actividad` con tarjetas de resumen diario, tabla y diseño consistente con Orderno.
- Login/logout mínimo para el personal y comando `orderno:staff` para crear usuarios.
- Tests de feature para auditoría y autenticación.
- Actualización de la documentación técnica.

No se modificaron migraciones antiguas ni la lógica existente del chatbot, pedidos, pagos o seguimiento.

---

### Añadido

| Archivo | Propósito |
|---|---|
| `database/migrations/2026_12_04_000001_create_activity_logs_table.php` | Crea la tabla `activity_logs` y sus índices |
| `app/Enums/ActivityAction.php` | Enum tipado de acciones con etiquetas y clases CSS |
| `app/Models/ActivityLog.php` | Modelo polimórfico con relaciones y scopes |
| `app/Observers/ActivityLogObserver.php` | Observer que registra los eventos de los modelos auditados |
| `app/Http/Controllers/ActivityLogController.php` | Listado paginado, filtro y estadísticas del día |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | Login, logout y regeneración de sesión |
| `resources/views/activity/index.blade.php` | Vista principal de la bitácora |
| `resources/views/activity/pagination.blade.php` | Paginación personalizada acorde al diseño |
| `resources/views/auth/login.blade.php` | Formulario de acceso del personal |
| `tests/Feature/ActivityLogTest.php` | Pruebas de observers, resumen, filtro y paginación |
| `tests/Feature/AuthenticationTest.php` | Pruebas de login, logout y credenciales inválidas |
| `CHANGELOG.md` | Este documento |

### Modificado

| Archivo | Cambio |
|---|---|
| `app/Providers/AppServiceProvider.php` | Registra los observers y el rate limiter `login` |
| `routes/web.php` | Añade `/login`, `/logout` y `/actividad` |
| `routes/console.php` | Añade el comando `orderno:staff` |
| `resources/views/layouts/app.blade.php` | Añade el enlace “Actividad”, usuario y botón “Salir” |
| `public/css/app.css` | Estilos de tarjetas, tabla, filtros, paginación y login |
| `README.md` | Documentación de la nueva funcionalidad, endpoints, seguridad y pruebas |

---

### Base de datos

La migración crea la siguiente estructura:

```text
activity_logs
├── id
├── user_id          nullable, FK users, nullOnDelete
├── action           string(20)  -> creado | actualizado | eliminado
├── model_type       string(150)
├── model_id         unsignedBigInteger
├── description      string(500)
├── created_at
├── updated_at
├── índice (action, created_at)
├── índice (model_type, model_id)
└── índice (created_at)
```

`activity_logs` es polimórfica: `model_type` almacena el FQCN del modelo y `model_id` su clave primaria. `user_id` es nullable porque las acciones del chatbot o de la consola no tienen usuario autenticado.

La migración usa únicamente APIs de `Schema`/`Blueprint`, por lo que es compatible con MySQL 8.x, MariaDB 10.6+ y SQLite (tests).

---

### Cómo funcionan los observers

`AppServiceProvider::boot()` registra el mismo observer sobre los tres modelos auditados:

```php
Order::observe(ActivityLogObserver::class);
MenuItem::observe(ActivityLogObserver::class);
MenuCategory::observe(ActivityLogObserver::class);
```

El observer implementa tres eventos:

| Evento | Acción registrada | Descripción |
|---|---|---|
| `created` | `creado` | Alta del modelo |
| `updated` | `actualizado` | Cambio de atributos relevantes |
| `deleted` | `eliminado` | Baja del modelo |

Cada registro guarda:

- `user_id`: usuario autenticado o `null` si la acción fue del chatbot/consola.
- `action`: valor del enum `ActivityAction`.
- `model_type` y `model_id`: modelo afectado.
- `description`: texto legible en español.

### Descripciones generadas

```text
Producto «Hamburguesa clásica» creado.
Producto «Hamburguesa clásica» actualizado (precio, stock).
Pedido «ORD-20261204-ABC123» creado por $ 12,50.
Pedido «ORD-20261204-ABC123» actualizado (estado: Pendiente de pago → Confirmado).
Categoría «Bebidas» eliminada.
```

Reglas aplicadas:

1. En `updated` se ignoran los cambios que solo afectan `updated_at`.
2. En pedidos, la transición de `status` se traduce a etiquetas legibles (`Pendiente de pago`, `Confirmado`, etc.).
3. Los atributos técnicos se traducen a nombres comprensibles (`price` → `precio`, `stock` → `stock`, `menu_category_id` → `categoría`).
4. Las descripciones se limitan a 500 caracteres para respetar la columna.
5. No se guardan teléfonos ni direcciones en la descripción.
6. Si la inserción de la bitácora falla, el error se escribe con `Log::warning` y la operación de negocio continúa.

---

### Panel de actividad

- Ruta: `GET /actividad`
- Nombre: `activity.index`
- Middleware: `auth`
- Paginación: 15 registros
- Filtro: `?action=creado|actualizado|eliminado`
- Resumen diario: total de acciones, creaciones, ediciones y eliminaciones
- Tabla: fecha, acción, descripción y usuario
- La vista respeta el CSS propio del proyecto y la CSP existente (sin scripts inline)

El enlace “Actividad” está disponible en la navegación principal. Si no hay sesión, redirige al login.

---

### Autenticación mínima

Se añadió un login con el guard `web` de Laravel:

| Ruta | Nombre | Middleware |
|---|---|---|
| `GET /login` | `login` | `guest` |
| `POST /login` | `login.store` | `guest`, `throttle:login` |
| `POST /logout` | `logout` | `auth` |

El rate limiter `login` permite 5 intentos por minuto por combinación de email + IP.

Para crear o actualizar el usuario de personal:

```bash
php artisan orderno:staff staff@orderno.test
```

El comando solicita la contraseña de forma interactiva y valida:

- Nombre requerido.
- Email válido.
- Contraseña de al menos 8 caracteres y confirmación.

No se almacenan credenciales por defecto en el repositorio.

---

### Pruebas

Resultado de la suite:

```text
Tests:    38 passed (137 assertions)
```

Nuevas pruebas incluidas:

- Registro de creación de producto con usuario autenticado.
- Registro de edición con campos modificados.
- Exclusión de `touch()` que solo actualiza `updated_at`.
- Registro de eliminación.
- Registro de creación de pedido y transición de estado.
- Redirección de invitados a `/login`.
- Acceso autenticado, resumen diario, filtro por acción y paginación.
- Filtros inválidos ignorados sin redirecciones ni errores.
- Renderizado de la página de login.
- Login válido, login inválido y logout.
- Creación de usuario staff mediante `orderno:staff` con contraseña hasheada.

Ejecutar:

```bash
php artisan test
```

En Laragon, si el binario PHP del PATH no tiene `mbstring`, usa el binario correcto:

```powershell
& "C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe" artisan test
```

---

### Pasos para probar la funcionalidad

#### 1. Preparar la base de datos

```bash
php artisan migrate
```

La migración crea `activity_logs`. No es necesario reiniciar migraciones antiguas.

#### 2. Crear el usuario de personal

```bash
php artisan orderno:staff staff@orderno.test
```

#### 3. Iniciar sesión

1. Abrir `/login`.
2. Ingresar el email y la contraseña creados.
3. Verificar la redirección a `/actividad`.

#### 4. Generar actividad

Desde la interfaz:

- Crear un pedido nuevo mediante el chatbot.

Desde Tinker, para probar productos y categorías:

```bash
php artisan tinker
```

```php
$item = \App\Models\MenuItem::query()->first();
$item->update(['stock' => $item->stock - 1]);

$category = \App\Models\MenuCategory::query()->first();
$category->update(['description' => 'Categoría actualizada desde Tinker']);

$item->delete();
```

#### 5. Verificar la bitácora

- Abrir `/actividad`.
- Confirmar las tarjetas de resumen.
- Probar el filtro “Creación”, “Edición” y “Eliminación”.
- Verificar la paginación y el usuario responsable.
- Confirmar que acciones del chatbot muestran “Sistema” cuando no hay sesión.

#### 6. Verificar protección

- Cerrar sesión.
- Intentar abrir `/actividad`.
- Confirmar la redirección a `/login`.

---

### Despliegue

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Después del despliegue:

1. Crear el usuario de personal con `php artisan orderno:staff`.
2. Verificar que `APP_KEY` esté configurada.
3. Confirmar que `/actividad` exige autenticación.
4. Revisar la política de retención de la bitácora.

### Rollback

```bash
php artisan migrate:rollback --step=1
```

Esto elimina únicamente `activity_logs`. No afecta pedidos, menú, pagos ni conversaciones.

---

### Notas y limitaciones

- La bitácora no rellena actividad histórica anterior a la migración.
- Los cambios de stock realizados con `query()->decrement()` dentro de `OrderService` no disparan eventos de modelo y no se auditan individualmente; la creación o cancelación del pedido sí queda registrada.
- `model_type` guarda el FQCN; si en el futuro se renombra una clase, los registros históricos conservan el valor anterior.
- El login es mínimo: no incluye roles ni policies. Cualquier usuario autenticado puede ver la bitácora.
- La bitácora guarda el nombre del producto/categoría y el número de pedido; no guarda teléfonos, direcciones ni datos de pago.
- Los archivos PHP nuevos usan `declare(strict_types=1);` y formato PSR-12 verificado con Laravel Pint.
