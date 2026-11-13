# Aviso de Safe Harbor y uso responsable

**Orderno — Sistema de Gestión de Pedidos con Agente IA**
Versión del aviso: 1.0 · Fecha: 13 de noviembre de 2026

Este documento complementa la [Licencia MIT](LICENSE). No sustituye asesoría legal, fiscal, sanitaria ni de protección de datos. Su objetivo es dejar claras las responsabilidades, los límites del software y las condiciones bajo las cuales el equipo permite su uso, modificación y distribución.

---

## 1. Código original y licencias de terceros

- El código de este repositorio fue desarrollado por el **Orderno Team** y se publica bajo **MIT**, una licencia permisiva que permite uso comercial, modificación, sublicenciamiento y distribución.
- Las dependencias de Composer, npm y servicios externos conservan **sus propias licencias y términos**. Revisa `composer.lock`, `package.json` y los términos de DeepSeek antes de desplegar.
- El menú, precios, nombres de productos, zonas y datos de pago incluidos en seeders y `.env.example` son **ejemplos ficticios**. No representan a ningún establecimiento real ni incluyen marcas registradas de terceros.
- Si adaptas el proyecto para un local real, eres responsable de contar con los derechos sobre su nombre, marca, recetas, fotografías y datos comerciales.

## 2. Software entregado “tal cual”

El software se proporciona **“AS IS”**, sin garantías expresas o implícitas de comerciabilidad, idoneidad para un fin particular, disponibilidad ininterrumpida, exactitud o ausencia de errores.

El equipo no garantiza que:

- el agente IA produzca siempre respuestas correctas;
- los cálculos de tiempos coincidan con la operación real;
- los pagos se concilien automáticamente;
- la base de datos esté libre de fallos o pérdidas;
- el sistema cumpla por sí solo con normativas fiscales, sanitarias o de consumo.

## 3. Decisiones asistidas por IA

El chatbot puede **alucinar** o malinterpretar lenguaje natural. Por diseño:

- los precios, totales y disponibilidad se calculan en el servidor, no por la IA;
- el pedido solo se crea con confirmación explícita del cliente;
- ningún pago se marca como confirmado por la IA;
- las herramientas están limitadas por una allow-list y validación estricta.

Aun así, **un humano debe validar** pagos, reembolsos, pedidos especiales, alergias, direcciones y cualquier situación fuera de lo común. La información sobre alérgenos es orientativa y debe confirmarse con la cocina.

## 4. Protección de datos personales

El sistema almacena nombre, teléfono, dirección de entrega, conversación y datos del pedido. Al operarlo:

- informa al cliente qué datos recopilas y para qué;
- recopila solo lo necesario;
- define una política de retención y eliminación (por ejemplo, anonimizar conversaciones después de X días);
- restringe el acceso del personal a lo estrictamente necesario;
- cumple la legislación aplicable de protección de datos y comercio electrónico de tu jurisdicción;
- no introduzcas datos sensibles (salud, datos bancarios completos, documentos de identidad) en el chat;
- usa HTTPS, backups cifrados y credenciales robustas en producción.

El proyecto incluye controles técnicos (sanitización, CSRF, CSP, rate limiting, minimización de logs), pero **la configuración operativa y el cumplimiento legal son responsabilidad del operador**.

## 5. Pagos, facturación e impuestos

- Las instrucciones de Pago Móvil, transferencia, efectivo y punto de venta son **plantillas configurables**. Verifica banco, teléfono, RIF, cuenta y titular antes de publicar.
- La confirmación de pagos es manual. El sistema no sustituye la conciliación bancaria ni la validación de comprobantes.
- La facturación fiscal, retenciones, impuestos, tasas de cambio y comprobantes legales deben gestionarse con los sistemas y asesores del local.
- Nunca solicites ni almacenes números de tarjeta, CVV, claves de banca en línea o datos equivalentes a través del chatbot.

## 6. Seguridad

Ningún sistema es 100 % seguro. Se aplicaron buenas prácticas, pero el operador debe:

- mantener PHP, Laravel, MySQL y dependencias actualizadas;
- ejecutar `composer audit` y revisar avisos;
- usar `APP_DEBUG=false` y HTTPS en producción;
- rotar claves y contraseñas;
- limitar permisos del usuario de base de datos;
- monitorear logs y rate limits;
- realizar backups y probar su restauración.

Si discovers una vulnerabilidad, repórtala de forma responsable al equipo antes de publicarla. No pruebes técnicas de explotación contra sistemas de terceros sin autorización.

## 7. Uso aceptable

No se permite usar este software para:

- fraude, suplantación de identidad o cobros engañosos;
- spam, acoso o extracción masiva de datos;
- venta de productos ilegales o no aptos para el consumo;
- eludir controles de seguridad o normativas aplicables;
- entrenar modelos con datos de clientes sin base legal y consentimiento.

## 8. Modificaciones por humanos o IA

Se permite y fomenta que personas o asistentes de IA **lean, modifiquen, refactoricen y amplíen** este código, siempre que:

- se conserve el aviso de copyright y la licencia MIT en las copias sustanciales;
- se documenten los cambios relevantes;
- se ejecuten las pruebas y revisiones de seguridad;
- no se eliminen los controles de protección sin una alternativa equivalente.

Las contribuciones generadas por IA deben ser revisadas por una persona antes de llegar a producción.

## 9. Limitación de responsabilidad

En la máxima medida permitida por la ley, los autores y contribuyentes no serán responsables por daños directos, indirectos, incidentales, especiales, punitivos o consecuentes, pérdida de beneficios, datos, reputación o negocio, derivados del uso o imposibilidad de uso del software, aunque se haya advertido de la posibilidad de tales daños.

## 10. Aceptación

Al clonar, instalar, desplegar o utilizar este software aceptas los términos de la [Licencia MIT](LICENSE) y de este aviso. Si no estás de acuerdo, no utilices el proyecto.

---

**Contacto del equipo:** abre un issue en el repositorio de GitHub o escribe al correo definido por el operador en `BUSINESS_EMAIL`.

> Este documento no constituye asesoría legal. Para operar comercialmente, consulta a un abogado y a un contador de tu jurisdicción.
