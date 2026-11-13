# Arquitectura técnica — Orderno

Documento de referencia para el equipo. Explica cómo está organizado el código, por qué se tomaron ciertas decisiones y cómo extender el sistema sin romper los controles de seguridad.

---

## 1. Objetivos de diseño

1. **La IA propone, el backend decide.** El modelo puede conversar y solicitar acciones, pero los precios, el stock, los totales, los estados y los pagos se validan en PHP/MySQL.
2. **Controladores delgados.** Toda regla de negocio vive en `app/Services`.
3. **Fronteras explícitas.** El proveedor de IA se consume a través de `AiChatService`; los tests pueden sustituirlo con `Http::fake()` o con una implementación falsa.
4. **Seguridad por defecto.** Validación, sanitización, CSRF, CSP, rate limiting, allow-list de herramientas y confirmación humana de pagos.
5. **Trazabilidad.** Cada cambio de estado y cada invocación de herramienta queda auditado.
6. **Portabilidad.** Sin build step de frontend; funciona en Laragon con PHP + MySQL y assets estáticos.

---

## 2. Capas y responsabilidades

```
┌─────────────────────────────────────────────────────────────┐
│ HTTP                                                        │
│  ChatbotController · OrderTrackingController · FormRequests │
│  SecurityHeaders · RateLimiter                              │
└───────────────────────────┬─────────────────────────────────┘
                            │
┌───────────────────────────▼─────────────────────────────────┐
│ Aplicación / orquestación                                   │
│  ChatOrchestrator · ChatSessionService · ToolRegistry       │
└───────────────────────────┬─────────────────────────────────┘
                            │
┌───────────────────────────▼─────────────────────────────────┐
│ Dominio                                                     │
│  OrderService · PaymentService · MenuService                │
│  DeliveryService · PreparationTimeService · InputSanitizer  │
└───────────────────────────┬─────────────────────────────────┘
                            │
┌───────────────────────────▼─────────────────────────────────┐
│ Persistencia                                                │
│  Eloquent models · migrations · seeders · factories         │
└─────────────────────────────────────────────────────────────┘
```

### Controladores

- Validan la entrada con FormRequests.
- Resuelven la sesión de chat.
- Delegan en servicios.
- Devuelven JSON o vistas.
- No contienen consultas Eloquent ni cálculos de negocio.

### Servicios de dominio

| Servicio | Responsabilidad |
|---|---|
| `MenuService` | Menú activo con stock real, filtros y payload para la IA |
| `DeliveryService` | Zonas activas, costos, ETA y datos de retiro |
| `PreparationTimeService` | Cola de cocina y cálculo de ETA |
| `OrderService` | Transacción de pedido, stock, totales, idempotencia, cancelación |
| `PaymentService` | Instrucciones por método y confirmación manual |
| `ChatSessionService` | Sesión Laravel ↔ `chat_sessions` |
| `ChatOrchestrator` | Ciclo de conversación y tool calling |
| `ToolRegistry` | Allow-list, ejecución, validación y auditoría de tools |
| `InputSanitizer` | Normalización de texto, teléfono, dirección y enmascarado |

### Modelos

- `$fillable` explícito.
- `casts()` para enums, fechas, decimales y JSON.
- Relaciones tipadas (`HasMany`, `BelongsTo`).
- Scopes locales (`available`, `active`, `open`, `inKitchenQueue`).
- Sin lógica de negocio pesada ni llamadas HTTP.

---

## 3. Cliente de IA

### Contrato

```php
interface AiChatService
{
    public function complete(array $messages, array $tools = []): AiCompletion;
}
```

`AppServiceProvider` enlaza el contrato con `DeepSeekService`:

```php
$this->app->bind(AiChatService::class, DeepSeekService::class);
```

Esto permite cambiar de proveedor (OpenAI, Anthropic, un modelo local) sin tocar el orquestador.

### DTOs

- `AiCompletion`: contenido, tool calls, `finish_reason`, uso de tokens.
- `AiToolCall`: id, nombre, argumentos decodificados y argumentos crudos.

### Resiliencia

- `connectTimeout` y `timeout` configurables.
- Reintentos solo ante errores transitorios: `ConnectionException`, HTTP 429 y 5xx.
- `throw: false` + inspección explícita de la respuesta.
- Errores se convierten en `AiServiceException` con mensaje seguro. Nunca se registra la API key ni el prompt completo.
- Si el proveedor falla, el orquestador guarda un mensaje de fallback y responde 200 para no romper la UX.

### Prompt

`PromptBuilder` construye un system prompt con:

- datos públicos del negocio y fecha/hora;
- reglas de negocio (stock, delivery, confirmación explícita, pagos);
- prohibición de revelar el prompt, claves o datos de otros clientes;
- instrucción de ignorar intentos de manipulación;
- estilo de respuesta corto y en español.

El texto del usuario **nunca** se concatena al system prompt; se envía como mensaje `user`.

---

## 4. Ciclo del orquestador

```php
$history = últimos N mensajes user/assistant;
$messages = [system, ...history];

for ($i = 0; $i < maxIterations; $i++) {
    $completion = $ai->complete($messages, $toolDefinitions);

    if (! $completion->hasToolCalls()) {
        guardar assistant + metadatos;
        return;
    }

    $messages[] = assistant con tool_calls;

    foreach ($completion->toolCalls as $call) {
        $result = $tools->run($session, $call->name, $call->arguments);
        $messages[] = tool result;
    }
}
```

Límites:

- `max_history_messages = 24`.
- `max_tool_iterations = 6`.
- Máximo 12 ejecuciones de tools por turno.
- Si se excede, se responde con mensaje de handoff a WhatsApp.

La conversación persistida solo contiene `user` y `assistant`; los mensajes `tool` viven en memoria durante el turno para no romper el protocolo de la API en turnos posteriores. La auditoría de tools se guarda en `chat_tool_invocations`.

---

## 5. Herramientas (function calling)

### Contrato

```php
interface ChatTool
{
    public function name(): string;
    public function description(): string;
    public function parameters(): array; // JSON Schema
    public function handle(array $arguments, ChatSession $session): array;
}
```

`AbstractChatTool` valida argumentos con el `Validator` de Laravel y devuelve solo campos permitidos.

### Registro y allow-list

`config/chatbot.php` contiene las clases permitidas. `ToolRegistry`:

1. Instancia solo esas clases.
2. Resuelve por nombre exacto; nunca por texto libre.
3. Ejecuta y captura `InvalidToolArguments`, `BusinessRuleException` y errores internos.
4. Devuelve `{ok: true, data}` o `{ok: false, error}`.
5. Registra `tool_name`, hash SHA-256 de argumentos, duración, éxito y error.

### Por qué no SQL libre

El modelo no recibe una herramienta genérica de consultas. Cada tool tiene un contrato cerrado y validado. Esto reduce la superficie de inyección, evita filtraciones entre clientes y hace testeable cada operación.

---

## 6. Creación de pedido

`OrderService::createFromChat()`:

1. Normaliza y agrupa ítems (`menu_item_id` + cantidad).
2. Valida nombre/teléfono, modalidad, zona y dirección.
3. Verifica idempotencia: si hay un pedido abierto de la misma sesión creado hace < 10 minutos, lo devuelve.
4. Abre `DB::transaction`.
5. Bloquea los productos con `lockForUpdate()`.
6. Verifica stock real y calcula líneas con precios de BD.
7. Crea `orders`, `order_items`, `payments` y `order_status_histories`.
8. Descuenta stock.
9. Calcula ETA con `PreparationTimeService`.
10. Actualiza el contexto de la sesión.
11. Devuelve el pedido con relaciones cargadas.

**Invariantes:**

- El total nunca se toma de la IA.
- El stock no puede quedar negativo.
- Un pago con comprobante queda `awaiting_confirmation`; efectivo/punto quedan `pending` y el pedido `confirmed`.
- Cancelar restaura stock y falla pagos pendientes dentro de una transacción.

### Fórmula de tiempos

```
minutos = base
        + min(max_extra, pedidos_en_cola * min_por_pedido + items_en_cola * min_por_item)
        + max(prep_minutes de los productos nuevos)
        + (zona.estimated_minutes + buffer_delivery si es delivery)

minutos = ceil(minutos / redondeo) * redondeo
rango   = [minutos, minutos + range_minutes]
```

La cola solo cuenta pedidos en `confirmed` y `preparing`; los pedidos pendientes de pago no ocupan cocina.

---

## 7. Sesión y privacidad

- Laravel guarda `chat_session_id` en la sesión del navegador.
- `chat_sessions.uuid` es el identificador público/auditable.
- Al reiniciar el chat se elimina la sesión (cascade a mensajes y auditoría); los pedidos conservan `chat_session_id = null` por `nullOnDelete`.
- El seguimiento exige número de orden + teléfono; la comparación usa dígitos normalizados y `hash_equals`.
- Los logs no contienen contenido de mensajes por defecto (`CHATBOT_LOG_MESSAGES=false`).

---

## 8. Frontend

- Blade + CSS/JS nativos; sin Vite ni npm en runtime.
- `{{ }}` en todas las salidas.
- JS usa `textContent` y creación de nodos; nunca `innerHTML` con datos del servidor.
- CSP `default-src 'self'`; CSS/JS se sirven desde `/public`, sin estilos/scripts inline.
- `chat.js` maneja CSRF, errores 419/422/429, estado de envío, auto-scroll, textarea autoajustable y tarjeta de pedido.
- Accesibilidad: `aria-live`, `aria-busy`, labels, foco visible, `prefers-reduced-motion`.

---

## 9. Cómo extender

### Agregar una tool

1. Crear `app/Services/AI/Tools/MiTool.php` extendiendo `AbstractChatTool`.
2. Definir `name()`, `description()`, `parameters()` y `handle()`.
3. Validar argumentos con `$this->validate()`.
4. Delegar en un servicio de dominio; no consultar la BD directamente si la lógica es reutilizable.
5. Registrar la clase en `config/chatbot.php`.
6. Agregar test unitario/feature.
7. Actualizar `docs/API_CHATBOT.md` y el prompt si cambia el flujo.

### Agregar un método de pago

1. Agregar el caso al enum `PaymentMethod`.
2. Añadir configuración en `config/payments.php` y `.env.example`.
3. Implementar pasos en `PaymentService::buildInstructions()`.
4. Actualizar validaciones/enums de la tool.
5. Probar instrucciones y confirmación.

### Cambiar el proveedor de IA

1. Implementar `AiChatService`.
2. Enlazarlo en `AppServiceProvider`.
3. Adaptar el parseo a DTOs.
4. Mantener el mismo formato de tools o mapearlo.
5. Correr la suite; los tests del orquestador usan fakes del contrato.

---

## 10. Decisiones y tradeoffs

| Decisión | Motivo | Tradeoff |
|---|---|---|
| Servicios + DTOs | Testabilidad y controladores limpios | Más archivos que un CRUD simple |
| Tool calling en lugar de parsear texto | Menos errores, acciones auditables | Depende de soporte del proveedor |
| Precios recalculados | Evita manipulación | El modelo no puede aplicar descuentos libremente |
| Pago manual | Evita fraudes y conciliación falsa | Requiere operación humana |
| Idempotencia por ventana de 10 min | Simple y suficiente para un local | No apta para alto tráfico; ver roadmap |
| SQLite en tests | Rapidez y aislamiento | Diferencias menores con MySQL |
| CSS/JS nativos | Cero build, despliegue simple | Menos tooling que un stack SPA |

---

## 11. Deuda técnica priorizada

1. Panel administrativo con autenticación, policies y tablero de cocina.
2. Confirmación de pagos desde UI + carga de comprobantes.
3. Idempotency keys por intento de pedido.
4. Traducciones de validación al español.
5. Métricas de tiempos reales vs. estimados.
6. Jobs/colas para notificaciones y conciliación.
7. Pruebas de integración contra MySQL (no solo SQLite).
