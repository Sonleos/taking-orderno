# Seguridad — Orderno

Guía práctica de controles implementados, riesgos residuales y checklist de producción. No es una auditoría formal ni asesoría legal.

---

## 1. Modelo de amenazas (resumen)

| Activo | Amenaza | Impacto | Control |
|---|---|---|---|
| API key de DeepSeek | Fuga por repo, logs o frontend | Costo, abuso, filtración | `.env` ignorado, solo backend, sin logs |
| Base de datos | Inyección SQL | Lectura/alteración total | Eloquent + bindings + validación estricta |
| Sesión del cliente | CSRF | Pedidos o resets no deseados | Token CSRF en formularios y fetch |
| Conversación | XSS | Robo de sesión, acciones en nombre del usuario | Escape Blade, textContent, CSP |
| Pedido | Manipulación de precios/stock | Pérdida económica | Cálculo server-side + transacción + locks |
| Pago | Confirmación falsa por IA | Fraude | Solo `PaymentService::confirm()` humano |
| Datos de clientes | Enumeración / fuga | Privacidad | Orden + teléfono, rate limit, logs mínimos |
| Herramientas IA | Prompt injection / tool abuse | Acciones no autorizadas | Allow-list, schemas, confirmación, límites |
| Infraestructura | Fuerza bruta / scraping | DoS, costo IA | Throttling por sesión/IP, límites de tokens |
| Dependencias | Vulnerabilidad conocida | Variable | `composer audit`, actualizaciones |

---

## 2. Controles implementados

### 2.1 CSRF

- Rutas de escritura dentro del grupo `web`.
- Formularios Blade con `@csrf`.
- `fetch` envía `X-CSRF-TOKEN` leído de `<meta name="csrf-token">`.
- `ChatSessionService::reset()` invalida la sesión y regenera el token.
- Nunca se desactiva `VerifyCsrfToken` para “arreglar” un mismatch.

### 2.2 XSS

- Todas las salidas usan `{{ }}` (escape HTML).
- No se usa `{!! !!}` con datos de usuario o del modelo.
- `public/js/chat.js` construye nodos con `textContent`; no usa `innerHTML`.
- CSP estricta:

```
default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none';
img-src 'self' data:; font-src 'self'; style-src 'self'; script-src 'self';
connect-src 'self'; object-src 'none'; form-action 'self'
```

- CSS y JS son archivos estáticos, sin `unsafe-inline`.
- `X-Content-Type-Options: nosniff` evita interpretación MIME incorrecta.

### 2.3 Inyección SQL

- Eloquent y Query Builder con bindings automáticos.
- No se interpola input en `whereRaw`, `selectRaw` ni `DB::statement`.
- Los identificadores de columnas/orden no provienen del usuario.
- Los IDs de productos se validan con `exists:menu_items,id` y se vuelven a consultar dentro de la transacción.
- El agente no tiene una tool de SQL libre.

### 2.4 Asignación masiva

- `$fillable` explícito en todos los modelos.
- Los FormRequests usan `validated()`; no se pasa `$request->all()` a `create()`.
- Los campos sensibles (estado de pago, total, stock) no son asignables desde la tool de creación: los calcula el servicio.

### 2.5 Validación y sanitización

- `SendChatMessageRequest` y `SearchOrderRequest` validan y normalizan.
- `InputSanitizer` elimina etiquetas HTML, bytes nulos y caracteres de control, normaliza saltos de línea y limita longitud con `mb_*`.
- No se aplica `htmlspecialchars()` al almacenar (evita doble escape); el escape ocurre en la vista.
- Cada tool valida su JSON Schema lógico con `Validator` y devuelve solo campos permitidos.
- Teléfonos y direcciones se normalizan antes de persistir.

### 2.6 Rate limiting

Registrado en `AppServiceProvider`:

| Limiter | Regla |
|---|---|
| `chatbot` | 12/min por sesión + 300/día por IP |
| `tracking` | 10/min por IP |

El frontend muestra mensajes claros para 429 y 419. Los límites son configurables por `.env`.

### 2.7 Secretos

- `.env` está en `.gitignore`; `.env.example` solo contiene placeholders.
- `DEEPSEEK_API_KEY` se lee en `config/services.php` y se usa solo en `DeepSeekService`.
- No se expone en Blade, JS, logs ni respuestas.
- En producción: `php artisan config:cache`, variables del gestor de secretos del servidor, rotación periódica.
- `APP_DEBUG=false` evita stack traces con datos sensibles.

### 2.8 Sesiones y cookies

- `SESSION_HTTP_ONLY=true`.
- `SESSION_SAME_SITE=lax`.
- En producción con HTTPS: `SESSION_SECURE_COOKIE=true`.
- `SESSION_ENCRYPT=true` es opcional si el payload contiene datos sensibles.
- Regeneración de sesión/token al reiniciar el chat.

### 2.9 Pagos

- El bot **nunca** llama a una tool que confirme pagos.
- `PaymentService::confirm()` es la única vía y está pensada para personal autenticado (la UI/policy es deuda del Sprint 2).
- Los métodos con comprobante quedan `awaiting_confirmation`.
- Se guarda referencia y fecha de confirmación.
- No se solicitan datos de tarjeta, CVV ni claves bancarias.
- Los datos del comercio se configuran por `.env`; revisar que sean correctos antes de operar.

### 2.10 Seguimiento de pedidos

- Requiere número de orden + teléfono.
- Se normalizan a dígitos y se compara con `hash_equals`.
- Error genérico: no revela si la orden existe.
- Rate limit por IP.
- No se muestran datos de pago sensibles ni el teléfono completo en la vista.

### 2.11 Auditoría

`chat_tool_invocations` guarda:

- `chat_session_id`, `tool_name`
- hash SHA-256 de argumentos (no PII en claro)
- éxito/error, duración, fecha

`order_status_histories` guarda cada transición con actor y nota.

### 2.12 IA y prompt injection

- El system prompt define límites y prohíbe revelar instrucciones/claves.
- El texto del usuario va como mensaje separado; no se concatena al system.
- Las tools tienen contratos cerrados y validación; no hay ejecución de código ni SQL libre.
- Se limita el número de iteraciones y de tool calls.
- Se limita el historial enviado (ventana de 24 mensajes).
- El contenido del modelo se almacena y se renderiza escapado.
- Un fallo del proveedor no bloquea la app: se responde con fallback.

### 2.13 Dependencias

```bash
composer audit
composer outdated
```

Revisar avisos antes de cada release. No actualizar a ciegas en producción sin tests.

---

## 3. Riesgos residuales

| Riesgo | Estado | Mitigación pendiente |
|---|---|---|
| Panel admin sin auth | No implementado | Sprint 2: Fortify + policies + middleware `auth` |
| Confirmación de pago sin UI | Servicio listo | Sprint 2: pantalla protegida + carga de comprobante |
| Idempotencia por ventana | Aceptable para un local | Idempotency key persistente para alto tráfico |
| Sin verificación de teléfono | El cliente declara el número | Código OTP opcional en Sprint 3 |
| Sin WAF/CDN | Depende del hosting | Rate limit en edge + reglas anti-bot |
| Sin cifrado de columnas PII | Datos en MySQL | Cifrado de dirección/teléfono si la normativa lo exige |
| Retención de conversaciones | Configurable manualmente | Job de anonimización/borrado programado |
| Alérgenos | Informativo | Validación humana y aviso legal visible |
| Traducciones de validación | Parcial | Publicar lang/es |

---

## 4. Checklist de producción

### Aplicación

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` generada y respaldada
- [ ] `APP_URL` con HTTPS
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `composer audit` sin vulnerabilidades críticas
- [ ] Logs en nivel `warning`/`error`, rotación configurada

### Base de datos

- [ ] Usuario MySQL dedicado con permisos mínimos (no `root`)
- [ ] Contraseña robusta
- [ ] Backups automáticos + prueba de restauración
- [ ] Migraciones aplicadas con `--force`
- [ ] Índices verificados con `EXPLAIN` para consultas críticas
- [ ] Retención de conversaciones definida

### Red y cookies

- [ ] HTTPS con certificado válido
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `SESSION_HTTP_ONLY=true`
- [ ] `SESSION_SAME_SITE=lax` (o `strict` si la UX lo permite)
- [ ] `SECURITY_HSTS=true`
- [ ] Firewall/WAF y límites de tasa en el proxy
- [ ] Cabeceras verificadas con `curl -I`

### IA y negocio

- [ ] `DEEPSEEK_API_KEY` cargada desde secreto, no en el repo
- [ ] Límite de gasto/alerta en el panel de DeepSeek
- [ ] Prompt revisado con el equipo
- [ ] Datos de Pago Móvil/transferencia verificados
- [ ] Métodos de pago habilitados correctamente
- [ ] Personal capacitado para validar comprobantes
- [ ] Política de privacidad y términos publicados
- [ ] Aviso de alérgenos visible

### Monitoreo

- [ ] Alertas de errores 5xx y 429
- [ ] Alertas de latencia/costo de IA
- [ ] Revisión semanal de `chat_tool_invocations` fallidas
- [ ] Revisión de intentos de prompt injection
- [ ] Plan de respuesta a incidentes y contactos

---

## 5. Respuesta a incidentes

1. **Contener:** revocar/rotar la API key y credenciales comprometidas.
2. **Preservar evidencia:** logs, accesos, invocaciones de tools; no borrar.
3. **Evaluar:** alcance (datos, pedidos, pagos), clientes afectados.
4. **Notificar:** según obligaciones legales y políticas internas.
5. **Corregir:** parche, pruebas de regresión, despliegue.
6. **Aprender:** post-mortem sin culpables, acción correctiva con responsable y fecha.

---

## 6. Pruebas de seguridad incluidas

- `SecurityHeadersTest`: CSP y cabeceras.
- `InputSanitizerTest`: tags, bytes nulos, límites, teléfonos.
- `ChatbotFlowTest`: sanitización antes de persistir; fallback si el proveedor falla.
- `OrderServiceTest`: stock insuficiente, idempotencia, precios server-side.
- `OrderTrackingTest`: teléfono incorrecto no revela el pedido.
- `PaymentServiceTest`: instrucciones sin secretos y confirmación manual.

Comando:

```bash
php artisan test
```
