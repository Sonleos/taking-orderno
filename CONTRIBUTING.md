# Contribuir a Orderno

Gracias por querer mejorar Orderno. Este documento describe cómo levantar el proyecto, cómo proponer cambios y qué se revisa antes de fusionar un Pull Request.

Al participar aceptas el espíritu de [`SAFE_HARBOR.md`](SAFE_HARBOR.md): uso responsable, sin garantías y respeto por la privacidad de los clientes.

---

## 1. Antes de empezar

| Requisito | Versión |
|---|---|
| PHP | 8.3+ con `openssl`, `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo`, `curl`, `zip`, `intl` |
| Composer | 2.x |
| MySQL | 8.x (Laragon en Windows) |
| Git | 2.x |

Para conversar con el bot necesitas una API key de DeepSeek. Para tests y para navegar la UI **no** la necesitas.

---

## 2. Puesta en marcha

```powershell
git clone https://github.com/TU-USUARIO/taking-orderno.git
cd taking-orderno

composer install
Copy-Item .env.example .env
php artisan key:generate

mysql -u root -e "CREATE DATABASE IF NOT EXISTS taking_orderno CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed

php artisan serve
```

Abre `http://127.0.0.1:8000`. Si usas Laragon, también funciona `http://taking-orderno.test`.

### Configurar la IA (opcional)

```dotenv
DEEPSEEK_API_KEY=sk-tu-clave-privada
```

- La clave va **solo** en `.env`.
- Nunca la escribas en código, tests, issues, capturas o commits.
- Sin clave, el chat responde con el mensaje de fallback; el resto de la app funciona.

---

## 3. Flujo de trabajo

| Rama | Propósito |
|---|---|
| `main` | Estable, protegida. Solo merge desde `develop` en release |
| `develop` | Integración del sprint |
| `feature/US-XX-descripcion` | Nueva funcionalidad |
| `fix/descripcion` | Corrección de bug |
| `docs/descripcion` | Documentación |
| `chore/descripcion` | Mantenimiento, dependencias, CI |

```powershell
git checkout develop
git pull
git checkout -b feature/US-28-tablero-cocina

# ... cambios ...

git add .
git commit -m "feat(orders): agregar tablero de cocina por estado"
git push -u origin feature/US-28-tablero-cocina
```

Abre el Pull Request hacia `develop` y solicita revisión de otro integrante.

### Convención de commits

Usamos [Conventional Commits](https://www.conventionalcommits.org/):

```text
feat(chat): agregar tool de zonas de delivery
fix(payments): validar referencia antes de confirmar
docs(readme): documentar variables de DeepSeek
test(orders): cubrir stock insuficiente
refactor(ai): extraer parseo de tool calls
chore(repo): actualizar .gitignore
```

Tipos permitidos: `feat`, `fix`, `docs`, `test`, `refactor`, `perf`, `chore`, `ci`, `security`.

---

## 4. Arquitectura y estilo

La regla de dependencias es **Controller → Service → Model**.

- **Controladores:** solo HTTP (validar, delegar, responder). Sin consultas Eloquent complejas.
- **Servicios:** toda la lógica de negocio. No conocen `Request`, `Response` ni sesiones HTTP.
- **Modelos:** relaciones, casts, scopes y accessors. Sin lógica de negocio pesada.
- **Vistas:** no consultan la base de datos; reciben datos del controlador o del view model.
- **Config:** valores de negocio y credenciales en `config/`, nunca hardcodeados en el prompt o en JS.

### PHP

- PSR-12 y Laravel Pint.
- Tipos de retorno y parámetros explícitos.
- `declare(strict_types=1);` en clases nuevas cuando sea coherente con el archivo.
- Nombres en inglés para código; textos de cara al usuario en español.
- Sin `dd()`, `dump()`, `var_dump()` ni código comentado.

```powershell
vendor/bin/pint
vendor/bin/pint --test
```

### Seguridad obligatoria en cada PR

- [ ] Validación de entrada en `FormRequest` o en el servicio.
- [ ] Consultas con Eloquent/Query Builder y bindings; nunca SQL concatenado.
- [ ] Salidas escapadas (`{{ }}` en Blade, `textContent` en JS). Nada de `innerHTML` con datos del modelo.
- [ ] Sin `{!! !!}` salvo HTML propio y justificado.
- [ ] Sin secretos ni PII en código, logs, tests o fixtures.
- [ ] Tools del agente solo desde la allow-list de `config/chatbot.php` y con argumentos validados.
- [ ] Pagos: el bot nunca confirma; solo `PaymentService::confirm()` con autorización de personal.

---

## 5. Pruebas

```powershell
php artisan test
```

- La suite usa SQLite en memoria (`phpunit.xml`); no requiere MySQL ni la API de DeepSeek.
- Usa `Http::fake()` para el cliente de IA.
- Toda regla de negocio crítica debe tener test: stock, precios, idempotencia, pagos, autorización, tracking.
- Nombra los tests por comportamiento: `it_rejects_orders_when_stock_is_insufficient`.
- No disminuyas la cobertura del flujo crítico.

Antes de abrir el PR:

```powershell
vendor/bin/pint --test
php artisan test
composer audit
```

---

## 6. Base de datos

- Migraciones nuevas, nunca editar una migración ya aplicada en `main`.
- Incluye `down()` correcto.
- Índices en columnas de búsqueda y FKs.
- Si agregas un estado, actualiza el enum PHP y la migración correspondiente.
- Prueba en limpio:

```powershell
php artisan migrate:fresh --seed
```

---

## 7. Documentación

Actualiza según el cambio:

| Cambio | Documento |
|---|---|
| Nueva tool o cambio de contrato del bot | `docs/API_CHATBOT.md` |
| Nueva capa, patrón o decisión | `docs/ARQUITECTURA.md` |
| Nuevo control de seguridad o riesgo | `docs/SEGURIDAD.md` |
| Historia, estimación o alcance | `docs/BACKLOG.md` |
| Instalación, variables o endpoints | `README.md` |

Escribe en español claro, con ejemplos ejecutables y sin credenciales reales.

---

## 8. Revisión de Pull Request

El PR se aprueba cuando:

1. El título sigue Conventional Commits y describe el cambio.
2. La descripción explica **qué** y **por qué**, e incluye cómo probarlo.
3. `php artisan test` y `vendor/bin/pint --test` pasan.
4. Otro integrante revisó la lógica y la seguridad.
5. No hay secretos, archivos generados ni `vendor/` en el diff.
6. La documentación afectada está actualizada.
7. Los criterios de aceptación de la historia están marcados.

### Checklist del revisor

- [ ] ¿La lógica vive en el servicio correcto?
- [ ] ¿Se valida toda entrada externa (incluidos argumentos de tools)?
- [ ] ¿Hay tests para el caso feliz y los errores?
- [ ] ¿Los pagos siguen requiriendo confirmación humana?
- [ ] ¿Se filtró algún dato personal a logs o respuestas?
- [ ] ¿El cambio rompe compatibilidad con SQLite en tests?

---

## 9. Reportar bugs y proponer ideas

Incluye:

- Pasos para reproducir.
- Resultado esperado vs. obtenido.
- Versión de PHP/Laravel/MySQL y sistema operativo.
- Logs relevantes **sin** API keys, teléfonos, direcciones ni nombres reales.

Para vulnerabilidades de seguridad, no abras un issue público: contacta al equipo por el canal privado indicado en [`docs/SEGURIDAD.md`](docs/SEGURIDAD.md).

---

## 10. Licencia

Al contribuir aceptas que tu aporte se distribuye bajo la **Licencia MIT** de este repositorio y que conservas la autoría moral de tu trabajo.

Copyright © 2026 **Orderno Team** — Leonardo Yacua, Keyver Rangel, Eric Mendoza, Jose Itriago, Carlos Materan.
