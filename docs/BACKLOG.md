# Backlog de Producto — Orderno

> Sistema de gestión de pedidos con agente IA para locales de comida.
> Documento vivo: se actualiza al cierre de cada Sprint Review.

| Campo | Valor |
|---|---|
| Producto | Orderno |
| Product Owner | Leonardo Yacua |
| Scrum Master | Carlos Materan |
| Equipo de desarrollo | Leonardo Yacua, Keyver Rangel, Eric Mendoza, Jose Itriago, Carlos Materan |
| Cadencia | Sprints de 1 semana (Sprint 1 se extendió a 2 por integración de IA) |
| Unidad de estimación | Story Points (Fibonacci: 1, 2, 3, 5, 8, 13) |
| Velocidad observada | ~40–45 pts/semana (equipo de 5) |
| Última actualización | 2026-11-13 |

---

## 1. Visión del producto

Permitir que un cliente pida comida en lenguaje natural —por chat— sin que la IA pueda inventar precios, vender productos agotados, prometer tiempos irreales o confirmar pagos que el local no ha validado.

**Objetivo del MVP:** cerrar el ciclo *conversación → pedido → pago local → seguimiento* con datos 100 % provenientes de la base de datos y confirmación humana de pagos.

**Métricas de éxito del MVP**

| Métrica | Meta |
|---|---|
| Pedidos creados sin intervención humana en el chat | ≥ 70 % de conversaciones con intención de compra |
| Pedidos con precio distinto al del menú | 0 |
| Pedidos con productos sin stock | 0 |
| Pagos confirmados por el bot | 0 (por diseño) |
| Latencia p95 de respuesta del chat | ≤ 8 s |
| Cobertura de tests del flujo crítico | ≥ 80 % de servicios de dominio |

---

## 2. Equipo, roles y capacidad

| Integrante | Rol Scrum | Responsabilidad técnica | Capacidad/sprint |
|---|---|---|---|
| **Leonardo Yacua** | Product Owner | `DeepSeekService`, prompt engineering, orquestador, controladores principales | 10–12 pts |
| **Keyver Rangel** | Developer | Modelo relacional, migraciones, Eloquent, relaciones, seeders | 8–10 pts |
| **Eric Mendoza** | Developer | Blade, UX del chat, CSS/JS, accesibilidad, tablero de cocina | 8–10 pts |
| **Jose Itriago** | Developer / Security | Pagos locales, facturación, auditoría, hardening, auth de personal | 8–10 pts |
| **Carlos Materan** | Scrum Master / QA | Documentación, estructura GitHub, testing, CI, métricas | 8–10 pts |

**Ceremonias**

- Sprint Planning: lunes (60 min).
- Daily async: 15 min en el canal del equipo.
- Refinamiento: miércoles (45 min).
- Sprint Review + Retro: viernes (60 min).

---

## 3. Convenciones del backlog

### Prioridad (MoSCoW)

| Código | Significado |
|---|---|
| `M` | Must have — sin esto no hay release |
| `S` | Should have — importante, admite workaround |
| `C` | Could have — deseable |
| `W` | Won't have (this sprint) — explícitamente fuera |

### Estados

`Backlog` → `Ready` → `In Progress` → `In Review` → `Done` / `Blocked`

### Estimación

- **1 pt:** cambio trivial, sin lógica nueva.
- **2 pts:** una clase/método con tests.
- **3 pts:** una funcionalidad pequeña con validación.
- **5 pts:** flujo completo en una capa (servicio + tests + doc).
- **8 pts:** integración entre capas o terceros.
- **13 pts:** épica candidata a división; no se planifica sin desglose.

### Plantilla de historia

```text
Como <rol>
quiero <acción>
para <beneficio>

Criterios de aceptación:
- [ ] ...
Notas técnicas:
- ...
Dependencias:
- ...
```

---

## 4. Definition of Ready (DoR)

Una historia entra a un sprint solo si:

1. Tiene rol, acción y beneficio explícitos.
2. Tiene criterios de aceptación verificables (mínimo 2).
3. Tiene estimación acordada por el equipo.
4. Tiene dueño asignado y dependencias identificadas.
5. Tiene diseño técnico suficiente (tabla, endpoint o componente definido).
6. No requiere una decisión de negocio pendiente del Product Owner.
7. Cabe en un sprint (≤ 8 pts) o está dividida.

## 5. Definition of Done (DoD)

Una historia se marca `Done` solo si:

1. Código mergeado a `develop` vía Pull Request revisado por otro integrante.
2. `php artisan test` pasa completo (sin tests omitidos injustificadamente).
3. `vendor/bin/pint --test` pasa.
4. Reglas de negocio críticas cubiertas por tests (stock, precios, pagos, autorización).
5. Sin secretos, credenciales ni PII en código, logs o tests.
6. Validación de entrada en FormRequest/servicio; salida escapada.
7. Documentación actualizada (`README.md`, `docs/` o docblock según aplique).
8. Migraciones probadas con `migrate:fresh --seed`.
9. Sin `dd()`, `dump()`, `var_dump()` ni código comentado.
10. Aceptado por el Product Owner en el Sprint Review.

---

## 6. Mapa de épicas

| ID | Épica | Objetivo | Prioridad | Estado |
|---|---|---|---|---|
| E1 | Fundaciones del proyecto | Entorno reproducible, repo, licencia y arquitectura | M | ✅ Done |
| E2 | Dominio y persistencia | Modelo relacional, enums, modelos y seeders | M | ✅ Done |
| E3 | Agente IA | Cliente DeepSeek, prompt, tools y orquestador | M | ✅ Done |
| E4 | Pedidos y logística | Creación transaccional, stock, zonas y ETA | M | ✅ Done |
| E5 | Pagos locales | Instrucciones y confirmación manual | M | ✅ Done (UI pendiente) |
| E6 | Experiencia de cliente | Chat, seguimiento, responsive y accesibilidad | M | ✅ Done |
| E7 | Seguridad y calidad | CSRF, CSP, sanitización, rate limiting, tests | M | ✅ Done |
| E8 | Operación del local | Panel de cocina, auth de personal, comprobantes | M | 🔜 Sprint 2 |
| E9 | Escala y crecimiento | Multi-sucursal, promociones, métricas, observabilidad | S | 🗓 Sprint 3 |

---

## 7. Sprint 0 — Fundaciones (completado)

**Objetivo:** dejar un entorno reproducible y las decisiones de arquitectura congeladas.
**Duración:** 1 semana · **Comprometido:** 21 pts · **Completado:** 21 pts

| ID | Historia | Dueño | Pts | Estado | Evidencia |
|---|---|---|---|---|---|
| US-00 | Configurar Laragon (PHP 8.3, extensiones, MySQL 8.4) y crear la base `taking_orderno` | Keyver | 3 | ✅ | `php -v`, MySQL activo |
| US-01 | Scaffolding Laravel 13 + Laravel Boost y estructura de carpetas | Carlos | 2 | ✅ | `composer.json`, `AGENTS.md` |
| US-02 | Repositorio, `.gitignore`, LICENSE MIT, SAFE_HARBOR y README base | Carlos | 3 | ✅ | `LICENSE`, `SAFE_HARBOR.md` |
| US-03 | Política de secretos: `.env.example` con placeholders, `.env` ignorado | Jose | 2 | ✅ | `.env.example`, `.gitignore` |
| US-04 | Diseño entidad-relación y enums de estado/pago/modalidad | Keyver | 5 | ✅ | `docs/ARQUITECTURA.md` |
| US-05 | Decisión de arquitectura: Controller → Service → Model, contratos de IA | Leonardo | 3 | ✅ | `app/Services`, `AiChatService` |
| US-06 | Backlog inicial, ceremonias y DoR/DoD | Carlos | 3 | ✅ | Este documento |

**Criterios de aceptación cumplidos**

- [x] Un integrante nuevo clona, ejecuta `composer install`, `migrate --seed` y levanta la app siguiendo el README.
- [x] `.env` no aparece en `git status`.
- [x] Toda decisión de negocio vive en `config/`, no en el prompt.

---

## 8. Sprint 1 — Vertical slice funcional (completado)

**Objetivo:** conversación real → pedido válido → instrucciones de pago → seguimiento.
**Duración:** 2 semanas (extendido por integración de IA) · **Comprometido:** 84 pts · **Completado:** 84 pts

### E2 — Dominio y persistencia

| ID | Historia | Dueño | Pts | Estado |
|---|---|---|---|---|
| US-07 | Migraciones de 10 tablas de dominio con índices y FKs | Keyver | 5 | ✅ |
| US-08 | Modelos Eloquent con `$fillable`, casts a enums, relaciones y scopes | Keyver | 5 | ✅ |
| US-09 | Seeders de menú demo y zonas de delivery | Keyver | 2 | ✅ |

**US-07 — Criterios de aceptación**

- [x] `menu_categories`, `menu_items`, `delivery_zones`, `orders`, `order_items`, `payments`, `order_status_histories`, `chat_sessions`, `chat_messages`, `chat_tool_invocations` existen en MySQL y SQLite.
- [x] FKs con `restrictOnDelete`/`cascadeOnDelete` según corresponde.
- [x] `orders.order_number` es único; `payments.order_id` indexado.
- [x] `migrate:fresh --seed` corre sin errores en MySQL y en SQLite (`:memory:`).

**US-08 — Criterios de aceptación**

- [x] Los estados se castean a `OrderStatus`, `FulfillmentType`, `PaymentMethod`, `PaymentStatus`, `ChatRole`.
- [x] `Order::items()`, `Order::payments()`, `Order::statusHistories()`, `Order::chatSession()` funcionan.
- [x] Ningún modelo usa `$guarded = []`.

### E3 — Agente IA

| ID | Historia | Dueño | Pts | Estado |
|---|---|---|---|---|
| US-10 | Cliente HTTP DeepSeek con timeout, reintentos y parseo de `tool_calls` | Leonardo | 8 | ✅ |
| US-11 | System prompt con guardrails y datos del negocio desde `config/` | Leonardo | 5 | ✅ |
| US-12 | `ToolRegistry` con allow-list y auditoría (hash de argumentos) | Leonardo | 5 | ✅ |
| US-13 | Tools `get_menu` y `check_item_stock` | Leonardo | 3 | ✅ |
| US-14 | Tools `list_delivery_zones` y `estimate_preparation_time` | Leonardo | 3 | ✅ |
| US-15 | Tool `create_order` + `OrderService` transaccional | Leonardo / Keyver | 8 | ✅ |
| US-16 | Tools `get_order_status` y `get_payment_instructions` | Leonardo | 3 | ✅ |
| US-17 | `ChatOrchestrator` con ciclo tools → respuesta y persistencia | Leonardo | 5 | ✅ |

**US-10 — Criterios de aceptación**

- [x] La API key se lee de `config('services.deepseek')` y nunca se envía al frontend ni se registra en logs.
- [x] Se reintenta solo en errores transitorios (conexión, 429, 5xx), con backoff.
- [x] Un `tool_call` con JSON inválido no rompe la conversación: se devuelve error controlado al modelo.
- [x] Tests con `Http::fake()` no consumen cuota real.

**US-12 — Criterios de aceptación**

- [x] Solo se ejecutan tools declaradas en `config('chatbot.tools')`.
- [x] Una tool desconocida devuelve error sin instanciar clases desde texto del usuario.
- [x] Cada invocación se audita con nombre, duración, `ok` y hash —no argumentos en claro—.
- [x] Los argumentos se validan antes de tocar la base de datos.

**US-15 — Criterios de aceptación**

- [x] El pedido solo se crea con `customer_confirmed === true`.
- [x] Los precios se recalculan en el servidor desde `menu_items`; se ignoran precios enviados por el modelo.
- [x] El stock se bloquea con `lockForUpdate()` dentro de una transacción.
- [x] Si un ítem no tiene stock suficiente, no se crea nada (rollback completo).
- [x] Se generan `order_items` (snapshot), `payments`, `order_status_histories` y ETA.
- [x] Reintentos dentro de 10 minutos devuelven el mismo pedido (idempotencia por sesión).

```gherkin
Escenario: stock insuficiente
  Dado un producto con stock 1
  Cuando el cliente confirma un pedido de 2 unidades
  Entonces la tool responde ok=false con "stock insuficiente"
  Y no existe ninguna orden nueva
  Y el stock del producto sigue en 1

Escenario: precio manipulado por el modelo
  Dado un producto con precio 5.00 en base de datos
  Cuando el modelo envía unit_price=0.01
  Entonces OrderService usa 5.00
  Y el total del pedido es 5.00 por unidad
```

### E4 — Pedidos y logística

| ID | Historia | Dueño | Pts | Estado |
|---|---|---|---|---|
| US-18 | `PreparationTimeService` con cola de cocina y buffers por zona | Leonardo | 3 | ✅ |

**US-18 — Criterios de aceptación**

- [x] Considera pedidos en estado confirmado/en preparación y sus ítems.
- [x] Aplica `KITCHEN_BASE_MINUTES`, minutos por pedido/ítem y tope máximo.
- [x] Delivery suma `DELIVERY_BUFFER_MINUTES`; pickup no.
- [x] Devuelve rango de minutos y hora estimada en `America/Caracas`.

### E5 — Pagos locales

| ID | Historia | Dueño | Pts | Estado |
|---|---|---|---|---|
| US-19 | `PaymentService`: instrucciones por método y confirmación manual | Jose | 5 | ✅ |

**US-19 — Criterios de aceptación**

- [x] Pago Móvil y transferencia generan pasos con banco, teléfono/cuenta, RIF y monto.
- [x] Efectivo y punto de venta indican pago contra entrega.
- [x] Métodos deshabilitados por env no se ofrecen.
- [x] Pago con comprobante queda `awaiting_confirmation`; el bot no puede confirmarlo.
- [x] `confirm()` es la única vía de cambio a `confirmed` y registra el cambio de estado.

### E6 — Experiencia de cliente

| ID | Historia | Dueño | Pts | Estado |
|---|---|---|---|---|
| US-20 | Interfaz de chat Blade responsive con respuestas rápidas | Eric | 8 | ✅ |
| US-21 | `chat.js`: CSRF, manejo 419/422/429, indicador de escritura, tarjeta de pedido | Eric | 5 | ✅ |
| US-22 | Página de seguimiento por número de orden + teléfono | Eric | 3 | ✅ |

**US-20/21 — Criterios de aceptación**

- [x] Render con `textContent`, sin `innerHTML` para datos del modelo.
- [x] Sin scripts ni estilos inline (compatible con CSP estricta).
- [x] CSRF reenviado tras `chat/reset`.
- [x] Mensajes de error amigables en 419, 422, 429 y 5xx.
- [x] Usable a 360 px de ancho y con navegación por teclado.

**US-22 — Criterios de aceptación**

- [x] Exige número de orden y teléfono; normaliza el teléfono.
- [x] Ante datos incorrectos responde genéricamente (no filtra existencia de pedidos).
- [x] Muestra estado, ítems, total, pago y ETA.

### E7 — Seguridad y calidad

| ID | Historia | Dueño | Pts | Estado |
|---|---|---|---|---|
| US-23 | Middleware de cabeceras (CSP, HSTS, X-Frame-Options, nosniff) | Jose | 3 | ✅ |
| US-24 | Rate limiting por sesión/IP para chat y seguimiento | Jose | 3 | ✅ |
| US-25 | Suite de tests (24 tests / 84 aserciones) | Carlos | 5 | ✅ |
| US-26 | Documentación: arquitectura, seguridad, API del bot, README | Carlos | 5 | ✅ |

**US-23 — Criterios de aceptación**

- [x] `Content-Security-Policy` sin `unsafe-inline` en scripts.
- [x] `X-Frame-Options: DENY` + `frame-ancestors 'none'`.
- [x] `X-Content-Type-Options: nosniff` y `Referrer-Policy` configurados.
- [x] HSTS solo activo con `SECURITY_HSTS=true`.

**US-25 — Criterios de aceptación**

- [x] `php artisan test` pasa en SQLite en memoria.
- [x] Cubre tool calling, sanitización, stock, totales, idempotencia, pagos, ETA, tracking y cabeceras.
- [x] Ningún test depende de la API real de DeepSeek ni de MySQL local.

### Incremento entregado

| Área | Entregable |
|---|---|
| Chat | `GET /`, `POST /chat/message`, `POST /chat/reset` |
| Seguimiento | `GET /pedido`, `POST /pedido` |
| Datos | 10 tablas + seeders de menú y zonas |
| IA | 7 tools con allow-list, validación y auditoría |
| Pagos | Instrucciones para 4 métodos + confirmación manual por servicio |
| Calidad | 24 tests, Pint, documentación completa |

**Deuda aceptada al cierre del Sprint 1**

- `PaymentService::confirm()` existe pero no tiene UI ni autorización (se resuelve en Sprint 2).
- Idempotencia por ventana de 10 min en lugar de `idempotency_key` por intento.
- Mensajes de validación de Laravel parcialmente en inglés.

---

## 9. Sprint 2 — Operación del local (planificado)

**Objetivo:** que el personal opere el negocio sin tocar la base de datos.
**Comprometido:** 40 pts · **Prioridad:** Must

| ID | Historia | Dueño | Pts | Prioridad |
|---|---|---|---|---|
| US-27 | Autenticación de personal (Fortify) con roles `admin`/`cocina` y policies | Jose | 8 | M |
| US-28 | Tablero de cocina con pedidos en tiempo real y transiciones de estado válidas | Eric / Leonardo | 8 | M |
| US-29 | Carga de comprobante y validación de pagos desde el panel | Jose | 5 | M |
| US-30 | Recibo interno en PDF con datos fiscales del comercio | Jose | 5 | S |
| US-31 | Notificaciones al cliente por WhatsApp/email en cambios de estado | Leonardo | 3 | S |
| US-32 | Panel de métricas del bot (tools usadas, conversión, errores) | Carlos | 3 | S |
| US-33 | Accesibilidad AA y traducción completa de validaciones al español | Eric | 3 | S |
| US-34 | CI (GitHub Actions), smoke test E2E y checklist de despliegue | Carlos | 5 | M |

**US-27 — Criterios de aceptación**

- [ ] Ninguna ruta de administración es accesible sin autenticación.
- [ ] Un usuario `cocina` no puede confirmar pagos ni ver datos financieros.
- [ ] Contraseñas con hash, rate limiting de login y sesión regenerada al autenticar.
- [ ] Tests de autorización para cada rol.

**US-28 — Criterios de aceptación**

- [ ] El tablero lista pedidos por estado y se actualiza sin recargar (polling o SSE).
- [ ] Solo se permiten transiciones definidas en `OrderStatus`; las inválidas devuelven 422.
- [ ] Cada transición escribe en `order_status_histories` con usuario y timestamp.
- [ ] Un pedido entregado/cancelado no puede volver a estados anteriores.

**US-29 — Criterios de aceptación**

- [ ] El comprobante se guarda fuera de `public/` y se sirve con autorización.
- [ ] Se valida tipo y tamaño de archivo; se rechazan ejecutables.
- [ ] Confirmar un pago requiere referencia y actualiza orden + historial en una transacción.
- [ ] El bot sigue sin poder confirmar pagos.

**US-34 — Criterios de aceptación**

- [ ] Pipeline ejecuta `composer audit`, Pint, tests y build en cada PR.
- [ ] El pipeline falla si `.env` o claves aparecen en el diff.
- [ ] `README.md` documenta el despliegue y el rollback.

---

## 10. Sprint 3 — Escala (planificado)

**Objetivo:** soportar crecimiento sin reescribir el núcleo.
**Estimado:** 45 pts · **Prioridad:** Should

| ID | Historia | Dueño | Pts |
|---|---|---|---|
| US-35 | Multi-sucursal con horarios y stock por sede | Keyver | 8 |
| US-36 | Cupones, combos y promociones con reglas de vigencia | Keyver | 5 |
| US-37 | Conciliación bancaria asistida (importar y cruzar referencias) | Jose | 8 |
| US-38 | Reportes: ticket promedio, top productos, tiempos reales vs. estimados | Carlos | 5 |
| US-39 | Colas para tareas lentas y observabilidad (logs estructurados, alertas) | Leonardo | 5 |
| US-40 | `idempotency_key` por intento de pedido | Leonardo | 3 |
| US-41 | Base de conocimiento (RAG) para preguntas frecuentes | Leonardo | 5 |
| US-42 | Pruebas de carga y hardening pre-producción | Jose | 6 |

---

## 11. Backlog no priorizado (Won't have / ideas)

| Idea | Motivo para no priorizar ahora |
|---|---|
| Pago en línea con pasarela (Stripe/Culqi) | Requiere contrato, KYC y cumplimiento; el MVP usa pago manual |
| App móvil nativa | La web responsive cubre el caso de uso |
| Recomendador personalizado con historial | Necesita volumen de datos real |
| Voz (speech-to-text) | Costo y latencia altos; validar primero texto |
| Multi-idioma (EN/PT) | Mercado actual es hispanohablante |
| Facturación fiscal electrónica | Depende de proveedor autorizado y normativa local |

---

## 12. Riesgos e impedimentos

| ID | Riesgo | Prob. | Impacto | Mitigación | Dueño |
|---|---|---|---|---|---|
| R1 | La IA inventa precios o disponibilidad | Media | Alto | Precios recalculados en servidor; tools con datos reales; tests | Leonardo |
| R2 | Prompt injection intenta saltarse reglas | Alta | Medio | System prompt + allow-list + validación de argumentos + sin SQL libre | Leonardo |
| R3 | Indisponibilidad o cambio de API de DeepSeek | Media | Alto | Timeout, reintentos, fallback configurable, contrato `AiChatService` | Leonardo |
| R4 | Doble venta por concurrencia de stock | Baja | Alto | Transacción + `lockForUpdate()` + tests | Keyver |
| R5 | Fraude con comprobantes de pago | Media | Alto | Confirmación humana obligatoria; referencia; auditoría | Jose |
| R6 | Fuga de `.env` o API key | Baja | Crítico | `.env` ignorado, placeholders, `composer audit`, revisión de PR | Jose |
| R7 | Enumeración de pedidos por teléfono | Media | Medio | Orden + teléfono, respuesta genérica, rate limiting | Jose |
| R8 | PII en logs o auditoría | Media | Alto | `CHATBOT_LOG_MESSAGES=false`, hash de argumentos | Carlos |
| R9 | Dependencia de una sola persona en IA | Media | Medio | Documentación en `docs/`, revisión cruzada, tests con fakes | Carlos |
| R10 | Costos de API fuera de control | Media | Medio | Rate limiting, límite de historial, monitoreo de uso | Leonardo |

**Impedimento activo:** no hay `DEEPSEEK_API_KEY` real en el entorno de desarrollo; el chat responde con fallback hasta configurarla. No bloquea tests ni UI.

---

## 13. Métricas y seguimiento

| Métrica | Fuente | Frecuencia |
|---|---|---|
| Velocity (pts completados) | Este backlog | Por sprint |
| Lead time de historias | PRs / tablero | Semanal |
| Tests y aserciones | `php artisan test` | Por PR |
| Errores de tools | `chat_tool_invocations` | Semanal |
| Conversaciones → pedidos | `chat_sessions` / `orders` | Semanal |
| Latencia p95 del chat | Logs | Semanal |

### Histórico de velocity

| Sprint | Comprometido | Completado | Notas |
|---|---|---|---|
| Sprint 0 | 21 | 21 | Fundaciones |
| Sprint 1 | 84 | 84 | Extendido a 2 semanas por integración de IA |
| Sprint 2 | 40 | — | Planificado |

---

## 14. Trazabilidad historia → código

| Historia | Archivos principales |
|---|---|
| US-07/08/09 | `database/migrations/`, `app/Models/`, `database/seeders/` |
| US-10 | `app/Services/AI/DeepSeekService.php` |
| US-11 | `app/Services/AI/PromptBuilder.php`, `config/chatbot.php` |
| US-12 | `app/Services/AI/ToolRegistry.php` |
| US-13/14/16 | `app/Services/AI/Tools/` |
| US-15 | `app/Services/AI/Tools/CreateOrderTool.php`, `app/Services/Orders/OrderService.php` |
| US-17 | `app/Services/Chat/ChatOrchestrator.php`, `ChatSessionService.php` |
| US-18 | `app/Services/Orders/PreparationTimeService.php` |
| US-19 | `app/Services/Payments/PaymentService.php`, `config/payments.php` |
| US-20/21/22 | `resources/views/`, `public/css/app.css`, `public/js/chat.js` |
| US-23/24 | `app/Http/Middleware/SecurityHeaders.php`, `app/Providers/AppServiceProvider.php` |
| US-25 | `tests/Feature/`, `tests/Unit/` |
| US-26 | `README.md`, `docs/` |

---

## 15. Política de cambios

1. Ninguna historia entra a un sprint sin pasar DoR.
2. Un cambio de alcance durante el sprint requiere acuerdo del Product Owner y se registra en la Retro.
3. Las historias nuevas se estiman en refinamiento, no en Daily.
4. La deuda técnica se prioriza si bloquea una historia `M` o afecta seguridad/datos.
5. Este documento se actualiza al cierre de cada Sprint Review; el historial no se borra.
