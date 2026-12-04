# Orderno

**Sistema de Gestión de Pedidos con Agente IA para locales de comida.**

Orderno combina un chatbot conversacional (DeepSeek + function calling) con un backend Laravel que valida menú, stock, zonas de delivery, cola de cocina y pagos locales antes de confirmar un pedido. El objetivo es que el cliente pida en lenguaje natural sin que la IA pueda inventar precios, vender productos agotados o confirmar pagos que no han sido validados por el local.

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)](https://mysql.com)
[![License](https://img.shields.io/badge/License-MIT-2f7358.svg)](LICENSE)
[![Tests](https://img.shields.io/badge/Tests-38%20passed-2f7358.svg)](tests)

---

## Tabla de contenido

1. [Estado del proyecto](#estado-del-proyecto)
2. [Funcionalidades](#funcionalidades)
3. [Stack técnico](#stack-técnico)
4. [Arquitectura](#arquitectura)
5. [Flujo del chatbot](#flujo-del-chatbot)
6. [Modelo de datos](#modelo-de-datos)
7. [Herramientas del agente](#herramientas-del-agente)
8. [Instalación en Laragon](#instalación-en-laragon)
9. [Configuración de DeepSeek](#configuración-de-deepseek)
10. [Uso y endpoints](#uso-y-endpoints)
11. [Bitácora de actividad](#bitácora-de-actividad)
12. [Seguridad](#seguridad)
13. [Pruebas](#pruebas)
14. [Equipo y metodología Scrum](#equipo-y-metodología-scrum)
15. [Git y GitHub](#git-y-github)
16. [Roadmap](#roadmap)
17. [Licencia y Safe Harbor](#licencia-y-safe-harbor)

---

## Estado del proyecto

**Sprint 1 — Vertical slice funcional + bitácora de actividad.**

Incluye el flujo completo de conversación, consulta de menú/stock/zonas, estimación de tiempos, creación de pedido con reserva de inventario, instrucciones de pago y seguimiento público. La actualización `1.1.0` incorpora autenticación mínima de personal y una bitácora automática de cambios sobre pedidos y menú. El panel administrativo completo, la conciliación bancaria automática y la facturación fiscal quedan en el backlog priorizado (ver [`docs/BACKLOG.md`](docs/BACKLOG.md)).

| Indicador | Estado |
|---|---|
| Migraciones MySQL | ✅ 11 tablas de dominio |
| Chatbot con tool calling | ✅ 7 herramientas |
| Reserva atómica de stock | ✅ Transacción + `lockForUpdate()` |
| Pagos locales | ✅ Pago Móvil, transferencia, efectivo, punto de venta |
| Bitácora de actividad | ✅ Observers + panel `/actividad` con filtros y resumen |
| Autenticación de personal | ✅ Login/logout con guard `web` y rate limiting |
| Seguridad | ✅ CSRF, CSP, sanitización, rate limiting, allow-list de tools |
| Pruebas | ✅ 38 tests / 137 aserciones |
| Documentación | ✅ Arquitectura, seguridad, backlog, API del bot y changelog |

---

## Funcionalidades

- **Menú y disponibilidad reales:** el agente consulta categorías, precios, stock y alérgenos desde MySQL; nunca responde con datos inventados.
- **Logística:** distingue delivery y pickup, lista zonas con costo/tiempo y exige dirección exacta cuando corresponde.
- **Tiempos de preparación:** calcula la cola real de cocina (pedidos e ítems confirmados/en preparación), aplica buffers por zona y devuelve un rango con hora estimada.
- **Pagos locales:** genera instrucciones paso a paso para Pago Móvil, transferencia, efectivo y punto de venta a domicilio.
- **Confirmación explícita:** el pedido solo se crea cuando el cliente confirmó el resumen (`customer_confirmed = true`).
- **Precios del servidor:** la IA solo envía IDs y cantidades; el backend recalcula subtotal, delivery y total.
- **Idempotencia:** evita pedidos duplicados si el modelo reintenta la herramienta.
- **Seguimiento:** consulta pública protegida por número de orden + teléfono.
- **UI responsive:** chat con respuestas rápidas, indicador de escritura, tarjeta de pedido y enlace a seguimiento.
- **Auditoría de tools:** registra invocaciones de herramientas con hash de argumentos, duración y resultado, sin almacenar PII en claro.
- **Bitácora de actividad:** registra automáticamente creaciones, ediciones y eliminaciones de pedidos, productos y categorías, con usuario responsable, filtro por acción, paginación y tarjetas de resumen diario.
- **Acceso del personal:** login/logout con el guard `web`, ruta `/actividad` protegida y comando `orderno:staff` para crear usuarios sin credenciales hardcodeadas.

---

## Stack técnico

| Capa | Tecnología |
|---|---|
| Framework | Laravel 13 (PHP 8.3) |
| Base de datos | MySQL 8.x / MariaDB 10.6+ (`utf8mb4`) — SQLite en memoria para tests |
| IA | DeepSeek Chat Completions API (`deepseek-chat`), compatible con OpenAI tools |
| Frontend | Blade + CSS/JS nativos (sin build step para la UI) |
| Autenticación | Guard `web` de Laravel + login/logout de personal |
| Auditoría | Observers de Eloquent + tabla polimórfica `activity_logs` |
| Sesión/caché/colas | Driver `database` |
| Estilos | CSS propio, mobile-first, CSP sin `unsafe-inline` |
| Pruebas | PHPUnit 12 + Laravel HTTP fakes |
| Entorno local | Laragon en Windows |

---

## Arquitectura

El proyecto sigue **POO + MVC** y separa la lógica de negocio en servicios. Los controladores solo coordinan HTTP: validan, delegan y responden.

```
app/
├── Enums/                          # OrderStatus, PaymentMethod, ActivityAction, etc.
├── Exceptions/                     # BusinessRuleException, AiServiceException, ...
├── Http/
│   ├── Controllers/
│   │   ├── ActivityLogController.php # Bitácora protegida + filtros
│   │   ├── Auth/
│   │   │   └── AuthenticatedSessionController.php # Login/logout
│   │   ├── ChatbotController.php     # Chat: index, send, reset
│   │   └── OrderTrackingController.php
│   ├── Middleware/
│   │   └── SecurityHeaders.php       # CSP, HSTS, X-Frame-Options, etc.
│   └── Requests/
│       ├── SendChatMessageRequest.php
│       └── SearchOrderRequest.php
├── Models/                         # Eloquent + relaciones + casts + scopes
│   ├── ActivityLog.php
│   ├── ChatMessage.php
│   ├── ChatSession.php
│   ├── ChatToolInvocation.php
│   ├── DeliveryZone.php
│   ├── MenuCategory.php
│   ├── MenuItem.php
│   ├── Order.php
│   ├── OrderItem.php
│   ├── OrderStatusHistory.php
│   └── Payment.php
├── Observers/
│   └── ActivityLogObserver.php     # Auditoría de Order, MenuItem y MenuCategory
├── Providers/
│   └── AppServiceProvider.php      # Bind AiChatService, observers y rate limiters
└── Services/
    ├── AI/
    │   ├── Contracts/AiChatService.php
    │   ├── Data/AiCompletion.php
    │   ├── Data/AiToolCall.php
    │   ├── DeepSeekService.php     # Cliente HTTP + retries + parseo de tools
    │   ├── PromptBuilder.php       # System prompt y guardrails
    │   ├── ToolRegistry.php        # Allow-list, ejecución y auditoría
    │   └── Tools/
    │       ├── ChatTool.php
    │       ├── AbstractChatTool.php
    │       ├── GetMenuTool.php
    │       ├── CheckItemStockTool.php
    │       ├── ListDeliveryZonesTool.php
    │       ├── EstimatePreparationTimeTool.php
    │       ├── CreateOrderTool.php
    │       ├── GetOrderStatusTool.php
    │       └── GetPaymentInstructionsTool.php
    ├── Chat/
    │   ├── ChatOrchestrator.php    # Ciclo user → tools → respuesta
    │   └── ChatSessionService.php
    ├── Delivery/DeliveryService.php
    ├── Menu/MenuService.php
    ├── Orders/
    │   ├── OrderService.php        # Transacción, stock, totales, historial
    │   └── PreparationTimeService.php
    ├── Payments/PaymentService.php # Instrucciones + confirmación manual
    └── Security/InputSanitizer.php
config/
├── chatbot.php                     # Negocio, prompt, tiempos, tools, límites
├── payments.php                    # Datos de pago y métodos habilitados
└── security.php                    # CSP y HSTS
database/
├── factories/
├── migrations/
└── seeders/                        # Menú demo + zonas de delivery
resources/views/
├── activity/{index,pagination}.blade.php
├── auth/login.blade.php
├── layouts/app.blade.php
├── chat/index.blade.php
└── orders/{track,show}.blade.php
public/
├── css/app.css
└── js/chat.js
docs/
├── ARQUITECTURA.md
├── BACKLOG.md
├── SEGURIDAD.md
└── API_CHATBOT.md
tests/
├── Feature/                        # Incluye ActivityLogTest y AuthenticationTest
└── Unit/
```

**Regla de dependencias:** `Controller → Service → Model`. Los servicios no conocen HTTP; los modelos no contienen lógica de negocio pesada; las vistas no consultan la base de datos.

---

## Flujo del chatbot

```mermaid
sequenceDiagram
    actor C as Cliente
    participant JS as chat.js
    participant CC as ChatbotController
    participant CO as ChatOrchestrator
    participant DS as DeepSeekService
    participant TR as ToolRegistry
    participant SV as Servicios de dominio
    participant DB as MySQL

    C->>JS: Escribe "Quiero 2 hamburguesas"
    JS->>CC: POST /chat/message (CSRF + throttle)
    CC->>CO: reply(session, message saneado)
    CO->>DS: messages + definiciones de tools
    DS-->>CO: tool_calls (get_menu / check_stock / ...)
    CO->>TR: run(tool, args, session)
    TR->>SV: menú, stock, zonas, tiempos, pedido, pagos
    SV->>DB: consultas con bindings / transacción
    DB-->>SV: datos reales
    SV-->>TR: resultado
    TR-->>CO: {ok, data} + auditoría
    CO->>DS: resultado de tools
    DS-->>CO: respuesta final en español
    CO->>DB: guarda mensaje assistant
    CO-->>CC: ChatMessage
    CC-->>JS: {reply, order?}
    JS-->>C: burbuja + tarjeta de pedido
```

**Creación de pedido (resumen):**

1. El modelo consulta menú y stock.
2. Pregunta delivery/pickup, zona/dirección, nombre y teléfono.
3. Presenta resumen y pide confirmación explícita.
4. Llama a `create_order` con `customer_confirmed: true`.
5. `OrderService` abre transacción, bloquea filas de productos, recalcula precios, descuenta stock, crea orden + ítems + pago + historial y calcula ETA.
6. El pago con comprobante queda **pendiente de validación humana**. El bot nunca marca pagos como confirmados.

---

## Modelo de datos

```mermaid
erDiagram
    MENU_CATEGORIES ||--o{ MENU_ITEMS : contiene
    MENU_ITEMS ||--o{ ORDER_ITEMS : aparece
    ORDERS ||--|{ ORDER_ITEMS : tiene
    ORDERS ||--o{ PAYMENTS : registra
    ORDERS ||--o{ ORDER_STATUS_HISTORIES : audita
    DELIVERY_ZONES ||--o{ ORDERS : aplica
    CHAT_SESSIONS ||--o{ CHAT_MESSAGES : conversa
    CHAT_SESSIONS ||--o{ ORDERS : origina
    CHAT_SESSIONS ||--o{ CHAT_TOOL_INVOCATIONS : audita
    USERS ||--o{ ACTIVITY_LOGS : registra
```

| Tabla | Propósito |
|---|---|
| `menu_categories` | Categorías activas y orden de presentación |
| `menu_items` | Productos, precio, stock, alérgenos y tiempo de preparación |
| `delivery_zones` | Zonas, costo y minutos estimados |
| `orders` | Cabecera del pedido, modalidad, estado, totales y ETA |
| `order_items` | Snapshot del producto y precio al momento de la compra |
| `payments` | Método, estado, monto, referencia e instrucciones |
| `order_status_histories` | Trazabilidad de cambios de estado |
| `chat_sessions` | Conversación y contexto del cliente |
| `chat_messages` | Historial user/assistant con metadatos |
| `chat_tool_invocations` | Auditoría de tools (hash de argumentos, duración, error) |
| `activity_logs` | Bitácora de altas, cambios y bajas de pedidos/menú con usuario responsable |

`activity_logs` es una tabla polimórfica: guarda `model_type` y `model_id` para apuntar a cualquier modelo auditado. `user_id` es nullable porque las acciones del chatbot o de la consola no tienen una sesión autenticada.

Los estados se guardan como `string` y se castean a enums PHP (`OrderStatus`, `PaymentMethod`, `PaymentStatus`), lo que facilita migraciones futuras sin `ALTER TABLE` por cada valor nuevo.

---

## Herramientas del agente

| Tool | Cuándo la usa el modelo | Datos que devuelve |
|---|---|---|
| `get_menu` | Saludar, mostrar menú o recomendar | Categorías, productos, precio, stock real, alérgenos |
| `check_item_stock` | Antes de confirmar una cantidad | Disponibilidad y máximo por producto |
| `list_delivery_zones` | Cliente pregunta por delivery/retiro | Zonas, costo, ETA y dirección del local |
| `estimate_preparation_time` | Cliente pregunta cuánto tarda | Rango de minutos, hora estimada y cola |
| `create_order` | Cliente confirmó el resumen | Número de orden, totales, ETA e instrucciones de pago |
| `get_order_status` | Cliente pide seguimiento | Estado, ítems, pago y ETA (requiere orden + teléfono) |
| `get_payment_instructions` | Cliente elige cómo pagar | Pasos, datos del comercio y monto (requiere orden + teléfono) |

Especificación completa en [`docs/API_CHATBOT.md`](docs/API_CHATBOT.md).

---

## Instalación en Laragon

### Requisitos

- Laragon con **PHP 8.3+** y extensiones `openssl`, `pdo_mysql`, `mbstring`, `fileinfo`, `curl`, `zip`, `intl`.
- **MySQL 8.x** iniciado desde Laragon.
- Composer 2.x.
- Cuenta/API key de DeepSeek (opcional para navegar la UI y correr tests; necesaria para conversar de verdad).

### Pasos

```powershell
# 1. Ir al directorio de Laragon
cd C:\laragon\www

# 2. Clonar el repositorio (o usar la carpeta existente)
git clone https://github.com/TU-USUARIO/taking-orderno.git
cd taking-orderno

# 3. Dependencias
composer install

# 4. Variables de entorno
Copy-Item .env.example .env
php artisan key:generate

# 5. Crear la base de datos
mysql -u root -e "CREATE DATABASE IF NOT EXISTS taking_orderno CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 6. Migrar y cargar menú/zona demo
php artisan migrate --seed

# 7. Crear el usuario de personal para la bitácora
php artisan orderno:staff staff@orderno.test

# 8. Levantar el servidor
php artisan serve
```

Abrir `http://127.0.0.1:8000` o configurar el virtual host de Laragon en `http://taking-orderno.test`.

El comando `orderno:staff` solicita la contraseña de forma interactiva y no deja credenciales en el repositorio. Ingresa luego en `/login` y abre `/actividad`.

> **Nota:** si tu instalación de Laragon no tiene `php.ini`, copia `php.ini-development` a `php.ini` y habilita las extensiones indicadas. En este entorno se habilitaron además `pdo_sqlite` y `sqlite3` para ejecutar la suite de tests.

### Variables importantes

| Variable | Descripción |
|---|---|
| `APP_URL` | URL base (`http://taking-orderno.test` en Laragon) |
| `DB_*` | Conexión MySQL |
| `APP_KEY` | Clave de cifrado de Laravel; generar con `php artisan key:generate` |
| `DEEPSEEK_API_KEY` | **Secreto**. Nunca se commitea ni se expone al frontend |
| `BUSINESS_*` | Datos públicos que el bot puede compartir |
| `PAGO_MOVIL_*`, `TRANSFER_*` | Datos de cobro del comercio |
| `PAYMENT_*_ENABLED` | Habilita/deshabilita métodos sin tocar código |
| `KITCHEN_*` | Parámetros del cálculo de tiempos |
| `SECURITY_HSTS` | Activar solo en producción con HTTPS |

---

## Configuración de DeepSeek

1. Crea una API key en el panel de DeepSeek.
2. Agrega la clave **solo** en `.env`:

```dotenv
DEEPSEEK_API_KEY=sk-tu-clave-privada
DEEPSEEK_BASE_URL=https://api.deepseek.com
DEEPSEEK_MODEL=deepseek-chat
DEEPSEEK_TIMEOUT=45
DEEPSEEK_RETRIES=2
```

3. Si usas configuración cacheada en producción:

```bash
php artisan config:cache
```

4. Verifica que `.env` esté ignorado por Git:

```bash
git check-ignore -v .env
```

**Sin API key:** la app funciona, el menú y el seguimiento están disponibles, pero el chat devolverá el mensaje de fallback configurado en `chatbot.chat.fallback_reply`. Los tests no consumen la API real: usan `Http::fake()`.

**Seguridad de la clave:** se lee desde `config('services.deepseek')`, nunca desde JavaScript, y no se incluye en logs ni en el prompt. El cliente usa timeouts explícitos y reintentos solo para errores transitorios (conexión, 429, 5xx).

---

## Uso y endpoints

| Método | Ruta | Nombre | Descripción |
|---|---|---|---|
| GET | `/` | `chat.index` | Interfaz del chat + info del local |
| POST | `/chat/message` | `chat.message` | Envía mensaje (JSON, CSRF, throttle) |
| POST | `/chat/reset` | `chat.reset` | Borra la conversación y regenera sesión/CSRF |
| GET | `/pedido` | `orders.track` | Formulario de seguimiento |
| POST | `/pedido` | `orders.search` | Busca por número de orden + teléfono |
| GET | `/login` | `login` | Formulario de acceso del personal |
| POST | `/login` | `login.store` | Valida credenciales (throttle por email + IP) |
| POST | `/logout` | `logout` | Cierra la sesión del personal |
| GET | `/actividad` | `activity.index` | Bitácora protegida con resumen, filtro y paginación |

Ejemplo de petición:

```bash
curl -X POST http://taking-orderno.test/chat/message \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "X-CSRF-TOKEN: <token>" \
  -b cookies.txt \
  -d '{"message":"¿Qué tienen para comer?"}'
```

Respuesta:

```json
{
  "reply": "Tenemos hamburguesas, pizza y pollo crispy. ¿Quieres ver precios?",
  "created_at": "2026-11-13T15:40:00-04:00",
  "order": null
}
```

Cuando se crea un pedido, `order` incluye `order_number`, `status_label`, `total`, `currency` y `estimated_ready_human`.

---

## Bitácora de actividad

La bitácora audita automáticamente los cambios importantes del negocio sin acoplar esa responsabilidad a los controladores ni a los servicios.

### Modelos auditados

| Modelo | Descripción generada |
|---|---|
| `Order` | Pedido creado, actualizado (incluye transición de estado) o eliminado |
| `MenuItem` | Producto creado, actualizado (precio, stock, disponibilidad, etc.) o eliminado |
| `MenuCategory` | Categoría creada, actualizada o eliminada |

### Funcionamiento

1. `AppServiceProvider` registra `ActivityLogObserver` sobre los tres modelos.
2. Cada evento `created`, `updated` o `deleted` inserta un registro en `activity_logs`.
3. `user_id` toma el usuario autenticado; si la acción viene del chatbot o de la consola, queda `null` y la vista muestra “Sistema”.
4. En las ediciones se excluyen cambios que solo afectan `updated_at`, para evitar ruido.
5. Un fallo al escribir la bitácora se registra con `Log::warning` y **no interrumpe** la operación de negocio.

Ejemplos de descripciones:

```text
Producto «Hamburguesa clásica» creado.
Producto «Hamburguesa clásica» actualizado (precio, stock).
Pedido «ORD-20261204-ABC123» actualizado (estado: Pendiente de pago → Confirmado).
Categoría «Bebidas» eliminada.
```

### Panel `/actividad`

- Requiere sesión autenticada (`auth`).
- Muestra tarjetas con el total de acciones del día, creaciones, ediciones y eliminaciones.
- Tabla paginada de 15 registros con fecha, acción, descripción y usuario.
- Filtro por tipo de acción mediante `?action=creado|actualizado|eliminado`.
- Diseño basado en el CSS propio de Orderno y compatible con la CSP existente.

### Crear un usuario de personal

```bash
php artisan orderno:staff staff@orderno.test
```

El comando pide la contraseña de forma segura y crea o actualiza el usuario. Para producción, usa una contraseña fuerte y elimina o rota las cuentas que ya no se utilicen.

### Extender la auditoría

Para auditar otro modelo:

1. Agrega su etiqueta en `ActivityLogObserver::MODEL_LABELS`.
2. Registra el observer en `AppServiceProvider::boot()`.
3. Si el modelo no tiene `name` ni `order_number`, ajusta `reference()` con el atributo identificador correspondiente.

La bitácora no rellena hechos históricos: comienza a registrar desde que se ejecuta la migración.

---

## Seguridad

Resumen; detalle y checklist de producción en [`docs/SEGURIDAD.md`](docs/SEGURIDAD.md).

| Amenaza | Mitigación implementada |
|---|---|
| CSRF | Middleware `web` + `@csrf` + header `X-CSRF-TOKEN` en `fetch`; el reset regenera el token |
| XSS | Blade `{{ }}` en todas las salidas, `textContent` en JS, CSP estricta, sin `{!! !!}` |
| Inyección SQL | Eloquent/Query Builder con bindings; sin interpolación de input; IDs validados |
| Asignación masiva | `$fillable` explícito en todos los modelos |
| Fuerza bruta / abuso | `throttle:chatbot` (12/min por sesión, 300/día por IP), `throttle:tracking` y `throttle:login` (5/min por email + IP) |
| Acceso no autorizado | `/actividad` protegida con middleware `auth`; login/logout con regeneración de sesión y CSRF |
| Datos sucios | `InputSanitizer` + FormRequests + validación de argumentos de tools |
| Fuga de secretos | `.env` ignorado, `.env.example` con placeholders, sin claves en logs/prompt/JS |
| Tools maliciosas | Allow-list en `config/chatbot.php`; nunca se instancia una clase desde texto del usuario |
| Prompt injection | System prompt con límites, tools acotadas, sin acceso a SQL libre ni a otros clientes |
| Pagos falsos | Solo `PaymentService::confirm()` (personal) cambia el estado; el bot jamás confirma pagos |
| Enumeración de pedidos | Seguimiento exige número + teléfono; respuesta genérica ante error |
| PII en logs | `CHATBOT_LOG_MESSAGES=false`; auditoría de tools guarda hash de argumentos, no el texto. `activity_logs` guarda descripciones de negocio sin teléfonos ni direcciones |
| Clickjacking | `X-Frame-Options: DENY` + `frame-ancestors 'none'` |
| MIME sniffing | `X-Content-Type-Options: nosniff` |
| HTTPS | `SESSION_SECURE_COOKIE`, `SECURITY_HSTS` y cookies `HttpOnly`/`SameSite=Lax` en producción |

**Checklist mínimo antes de producción:** `APP_DEBUG=false`, clave rotada, HTTPS, `SESSION_SECURE_COOKIE=true`, `SECURITY_HSTS=true`, contraseñas de personal fuertes y rotadas, backups automáticos, usuario MySQL con permisos mínimos, `composer audit`, revisión de logs y política de retención de conversaciones y bitácora.

---

## Pruebas

```bash
php artisan test
```

Cobertura actual:

- Parseo de tool calls y errores controlados de DeepSeek.
- Ciclo completo del orquestador con `Http::fake()`.
- Sanitización de HTML/caracteres de control.
- Reserva de stock, totales, idempotencia y rechazo por stock insuficiente.
- Confirmación manual de pagos y transición de estados.
- Cálculo de cola de cocina y buffers de delivery.
- Seguimiento con validación de teléfono.
- Cabeceras de seguridad.
- Registro automático de creación, edición y eliminación en la bitácora.
- Descripciones en español, transiciones de estado y exclusión de `updated_at` sin cambios reales.
- Acceso protegido a `/actividad`, resumen diario, filtro por acción y paginación.
- Ignorar filtros inválidos sin redirecciones ni errores.
- Login válido/inválido, logout y redirección de invitados.
- Creación de usuario staff con `orderno:staff` y contraseña hasheada.

```text
Tests:    38 passed (137 assertions)
```

`phpunit.xml` incluye una `APP_KEY` exclusiva para testing con `force="true"`, por lo que la suite no depende de que `.env` tenga una clave configurada. Para el entorno de desarrollo y producción, la clave real se genera con `php artisan key:generate`.

Para pruebas con MySQL real:

```bash
php artisan test --env=testing
```

`phpunit.xml` fuerza SQLite en memoria para que la suite sea rápida y aislada.

---

## Equipo y metodología Scrum

| Integrante | Rol / responsabilidad |
|---|---|
| **Leonardo Yacua** | Integración IA (`DeepSeekService`), prompt engineering, orquestador y controladores principales |
| **Keyver Rangel** | Diseño relacional, modelos Eloquent, migraciones, relaciones y seeders |
| **Eric Mendoza** | Interfaz Blade, UX del chat, componentes frontend y accesibilidad |
| **Jose Itriago** | Facturación, lógica de pagos locales, auditoría y hardening de seguridad |
| **Carlos Materan** | Documentación técnica, estructura del repo GitHub, testing y Scrum Master |

**Ceremonias:** Sprint Planning (lunes), Daily async (15 min), Review + Retro (viernes).
**Cadencia:** sprints de 1 semana.
**Definición de terminado (DoD):** código + tests + revisión de otro integrante + documentación actualizada + sin secretos + PR aprobado.

Backlog completo, historias, estimaciones y criterios de aceptación en [`docs/BACKLOG.md`](docs/BACKLOG.md).

---

## Git y GitHub

La guía completa para contribuir (entorno, ramas, commits, pruebas y revisión) está en [`CONTRIBUTING.md`](CONTRIBUTING.md).

### Ramas

| Rama | Uso |
|---|---|
| `main` | Producción estable, protegida |
| `develop` | Integración del sprint |
| `feature/US-XX-descripcion` | Nueva funcionalidad |
| `fix/descripcion` | Corrección |
| `docs/descripcion` | Documentación |

### Convención de commits

```
feat(chat): agregar tool de zonas de delivery
fix(payments): validar referencia antes de confirmar
docs(readme): documentar variables de DeepSeek
test(orders): cubrir stock insuficiente
chore(repo): actualizar .gitignore
```

### Flujo

```bash
git checkout -b feature/US-07-checkout
# ... cambios ...
git add .
git commit -m "feat(orders): crear pedido con reserva de stock"
git push -u origin feature/US-07-checkout
```

Abrir Pull Request hacia `develop`, solicitar revisión de otro integrante y esperar CI verde.

### Primer push

```bash
git init
git add .
git commit -m "chore: inicializar Orderno (Laravel 13 + agente IA)"
git branch -M main
git remote add origin https://github.com/TU-USUARIO/taking-orderno.git
git push -u origin main
```

> Antes del primer commit verifica: `git status` no debe mostrar `.env`, `vendor/`, `node_modules/`, `database/*.sqlite` ni claves.

---

## Roadmap

### Sprint 2 — Operación
- Autenticación de personal completa (Laravel Fortify) + policies y roles.
- Tablero de cocina en tiempo real (polling/SSE) y cambio de estados.
- Validación de comprobantes con carga de imagen y referencia.
- Facturación interna / recibo PDF.
- Notificaciones por WhatsApp/email.
- Exportación CSV y política de retención de la bitácora.

### Sprint 3 — Escala
- Multi-sucursal y horarios por sede.
- Cupones, combos y promociones.
- Conciliación bancaria asistida.
- Métricas: ticket promedio, productos más vendidos, tiempos reales vs. estimados.
- Colas para tareas lentas y observabilidad (logs estructurados, alertas).

### Deuda técnica conocida
- El panel administrativo completo aún no existe; la confirmación de pagos está disponible como servicio (`PaymentService::confirm`) pero falta la UI + autorización.
- La autenticación actual es un login mínimo sin roles; cualquier usuario autenticado puede ver la bitácora.
- La idempotencia de pedidos usa una ventana de 10 minutos por sesión; para alto tráfico conviene una `idempotency_key` por intento.
- El seguimiento público no usa autenticación; se mitiga con orden + teléfono y rate limiting.
- Faltan traducciones completas de mensajes de validación de Laravel al español.
- La bitácora no registra cambios de stock realizados con consultas masivas (`query()->decrement()`), porque no disparan eventos de modelo.

---

## Licencia y Safe Harbor

Este proyecto se distribuye bajo **Licencia MIT**. Puedes usarlo, copiarlo, modificarlo, fusionarlo, publicarlo, distribuirlo, sublicenciarlo y venderlo, siempre que conserves el aviso de copyright y la licencia.

Además se incluye un aviso de **Safe Harbor / uso responsable** en [`SAFE_HARBOR.md`](SAFE_HARBOR.md): el software se entrega “tal cual”, sin garantías; el equipo no se responsabiliza por decisiones de negocio, cumplimiento fiscal, regulatorio o de protección de datos derivadas de su uso. El código es original del equipo y las dependencias conservan sus propias licencias.

> **Aviso:** “Safe Harbor” aquí describe una intención de uso responsable y ausencia de garantías; no constituye asesoría legal ni un escudo legal automático. Antes de operar comercialmente, valida pagos, facturación, protección de datos y términos con un profesional.

Copyright © 2026 **Orderno Team** — Leonardo Yacua, Keyver Rangel, Eric Mendoza, Jose Itriago, Carlos Materan.
