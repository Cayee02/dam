# Changelog

## 3.4.28 — 2026-12-16
- **Corregido el mismo error al confirmar un cobro** (aparecía como notificación de error, no como pantalla 500, porque `LazyLoadingViolationException` hereda de `RuntimeException` y el formulario de cobro la captura como error de validación): `PaymentService::confirm()` y `PaymentService::confirmCashBundle()` bloqueaban el pedido (`lockForUpdate`) y calculaban el saldo sin cargar `items.modifiers`, así que cualquier pedido con 2 o más artículos rompía justo al intentar cobrarlo, tanto con un método de pago normal como con efectivo en varias monedas.
- Mismo arreglo preventivo en `TableSessionService::close()`: el pedido se cargaba con `items` pero no `items.modifiers` ni `payments.refunds` antes de verificar si la mesa tiene saldo pendiente para cerrarse.
- Nuevas pruebas en `CashFlowTest` que confirman un pago (normal y en efectivo mixto) sobre un pedido con 2 artículos, uno con adicional — se verificó que ambas fallan sin la corrección y pasan con ella.
- 317 pruebas, 1312 aserciones, 0 fallos.

## 3.4.27 — 2026-12-16
- **Corregido error 500 real en producción**: `/cash` (turno de caja), `/cash/orders` y el modal de "cobro rápido" del POS rompían con `LazyLoadingViolationException` en cuanto un pedido tenía 2 o más artículos. Las tres consultas cargaban `items` pero no `items.modifiers`, necesario para calcular el saldo de cada pedido.
- Mismo arreglo preventivo en la cuenta del cliente (`/portal/bill`, página pública que el cliente abre desde la mesa): no cargaba ninguna relación antes de calcular el total, así que se habría roto igual apenas la cuenta tuviera 2 artículos.
- Nuevas pruebas de regresión en `CashFlowTest`, `PosFlowTest` y `DigitalOrderTest` con pedidos de 2 artículos (uno con un adicional) para que estas páginas no vuelvan a romperse en silencio — se confirmó que cada prueba falla sin su corrección y pasa con ella.
- 315 pruebas, 1308 aserciones, 0 fallos.

## 3.4.26 — 2026-12-04
- **Nuevo reporte `/reports/consumptions`: consumos diarios por mesa y cliente.** Muestra una fila por cada pedido del día, numerado por mesa (`Mesa 1 · Cliente 1`, `Mesa 1 · Cliente 2`, `Mesa 3 · Cliente 1`). La misma mesa puede repetirse varias veces; no se agrupan mesas ni se fusionan totales.
- El día se define por la fecha de apertura del pedido (`orders.created_at`). Se incluyen pedidos abiertos y pendientes de pago con su estado; se excluyen pedidos cancelados y los que no tienen artículos vigentes.
- Los totales del día se separan por moneda del pedido (PYG, USD, BRL) y nunca se suman entre sí. Cada fila muestra subtotal, cargo por servicio, descuento, total, pagado y saldo.
- Botón **Detalles** por consumo con mesa, cliente, mozo, hora, estado, artículos (cantidad, precio, adicionales), pagos y desglose de totales. El modal cierra con Escape.
- **Exportación XLSX** con tres hojas (consumos, detalle de artículos y pagos) y **PDF A4 horizontal** paginado. **Impresión A4** vertical y **rollo térmico de 80 mm** con una copia y sin autoimpresión.
- Acceso restringido a `view-reports` (Administrador y Gerente), exportaciones con `throttle:exports` y enlace en la navegación de Reportes.
- Corregido `XlsxExporter` para conservar la precisión decimal de importes y cantidades (antes convertía a `float`); los pedidos cancelados ya no aparecen en el reporte.
- Traducciones ES/EN/KO, estilos táctiles del listado/detalle y pruebas nuevas en `ConsumptionsReportTest` (numeración, repetición de mesa, monedas, detalle, exportaciones, impresiones y permisos).
- 311 pruebas, 1303 aserciones, 0 fallos. `npm run build` OK.

## 3.4.25 — 2026-12-03
- **El motivo del descuento ya no es obligatorio** en el cobro (`/cash/orders/{order}`): la validación pasó a `nullable`, el servicio acepta motivo vacío y guarda `null` en ese caso. El descuento sigue registrando usuario, fecha y valor en la auditoría, y guarda el motivo cuando se escribe.
- **Rediseño de `/cash/orders`**: la tabla densa se reemplazó por tarjetas táctiles con mesa, pedido, ocupantes, hora de apertura, estado y desglose de total/pagado/saldo. Cada tarjeta tiene acciones grandes de 48 px: **Cobrar** para pendientes; comprobante(s) y ticket de compra para saldadas.
- Nuevo resumen superior con conteo de pedidos totales, pendientes y saldadas, más filtros táctiles por estado y búsqueda por mesa con restablecimiento.
- Estados vacíos diferenciados para "sin pedidos" y "sin resultados con el filtro".
- Traducciones nuevas en ES/EN/KO y estilos `.lr-orders-*` / `.lr-cash-order*` en `app.css`.
- Reglas y documentación actualizadas: `AGENTS.md`, `docs/BUSINESS_RULES.md` (motivo opcional), `docs/OPEN_QUESTIONS.md` y `docs/SECURITY.md`.
- Nueva prueba de filtros en `CashFlowTest` y prueba de descuento sin motivo en `DiscountAndServiceChargeTest`.
- 301 pruebas, 1222 aserciones, 0 fallos. `npm run build` OK.

## 3.4.24 — 2026-12-03
- **Auditoría completa y corrección del mismo tipo de error 500 en casi todos los módulos** (catálogo, cocina, caja, configuración, POS, portal del cliente): faltaba cargar `.translations` (y en algunos casos relaciones intermedias enteras) en las consultas de categorías, grupos de adicionales, adicionales y estaciones de cocina usadas por `->translate()`. Con 2 o más filas en pantalla, Eloquent rompía la página entera con `LazyLoadingViolationException`.
- Módulos corregidos: `catalog.products` (categoría del producto en la tabla), `catalog.modifiers` (grupo del adicional en la tabla y en el filtro), `catalog.preview` (categoría del producto), `kitchen.board` y `settings.printers` (nombre de estación en los chips/selector), `pos.session` (grupos de adicionales al elegir o editar un producto), `portal.menu` (categoría del producto y grupos de adicionales al pedir desde el celular), impresión de comanda de cocina y los tres tickets de caja (precuenta, comprobante de pago, ticket de compra: nombre de producto).
- Corregido además un caso que no era de vista: `ProductPricingService::calculate()` no cargaba las traducciones de los adicionales ni de los grupos de respaldo, así que el mensaje de error de "adicional no permitido" o "demasiados adicionales" podía romper con el mismo error en vez de mostrarse.
- Nuevas pruebas de regresión en `CatalogManagementTest`, `PosFlowTest` y `DigitalOrderTest` que crean siempre **2 o más** filas (dos productos en categorías distintas, dos grupos de adicionales con dos adicionales cada uno) para ejercer de verdad la protección contra carga perezosa — se confirmó que cada una de estas pruebas falla sin su corrección correspondiente y pasa con ella.
- 300 pruebas, 1214 aserciones, 0 fallos.

## 3.4.23 — 2026-12-03
- **Corregido error 500 en `/cash/orders`** (`LazyLoadingViolationException` sobre `Order::items`): la consulta listaba pedidos con `session`, `payments` y `creator`, pero no con `items` ni `payments.refunds`, que son necesarios para calcular total, pagado y saldo.
- Mismo refuerzo preventivo en `/cash`: los pedidos con saldo pendiente y el turno actual ahora cargan `items`, `payments.refunds` y `opener` de antemano.
- Tickets internos: el ticket de compra carga los items/pagos antes de validar el saldo y ambos comprobantes cargan `method.translations` y los reembolsos, evitando el siguiente 500 al imprimir.
- Nueva prueba `test_orders_page_calculates_totals_without_lazy_loading` en `CashFlowTest`.

## 3.4.22 — 2026-12-03
- **Corregido error 500 real en `/reports/cash`** (y en `/reports`, `/reports/sales`): `ReportService` cargaba el método de pago de cada cobro (`payments.method`) pero no sus traducciones, y el reporte sí usa el nombre traducido del método. Con dos o más cobros en pantalla, Eloquent lo detectaba como carga perezosa prohibida y la página rompía con `LazyLoadingViolationException`.
- Mismo problema corregido en `PaymentService::confirm()` (nombre del método impreso en el recibo) y en el filtro de métodos de pago del reporte de ventas.
- Hallazgo importante sobre `preventLazyLoading()` (Opción D, 3.4.19): Eloquent sólo activa esta protección en colecciones de **2 o más** modelos; una sola fila (`find`, `first`, `findOrFail`) nunca la dispara, aunque igual ejecuta la consulta extra. Por eso estos casos no aparecieron antes en las pruebas: sus fixtures usaban un solo pago. Se actualizó `tests/Feature/ReportsTest.php` para crear siempre 2 o más pagos y detectar este tipo de problema de verdad.
- 294 pruebas, 1201 aserciones, 0 fallos.

## 3.4.21 — 2026-12-03
- `/cash`: el formulario de apertura de turno ahora muestra los tres campos de moneda (PYG, USD, BRL) uno al lado del otro en tablet/escritorio, como tarjetas compactas con código de moneda, nombre y símbolo.
- Corregida la cascada CSS: `.lr-form-grid` (2 columnas) sobrescribía a `.lr-cash-money-grid` (3 columnas) por orden de definición, dejando los campos en 2+1.
- El cierre de turno usa el mismo diseño de tarjetas por moneda y muestra una ayuda con el criterio del arqueo.
- Nuevos textos `cash.dashboard.opening_hint` y `cash.dashboard.counted_hint` (ES/EN/KO).

## 3.4.20 — 2026-12-03
- **Cargo por servicio configurable** en `/admin/settings`: importe fijo o porcentaje, con etiqueta propia para el ticket. Se guarda como snapshot en cada pedido al abrir la mesa (o al crear el pedido digital), igual que el precio de cada línea: si el administrador cambia el porcentaje después, los pedidos ya abiertos no se alteran.
- **Descuento manual** en el cobro (`/cash/orders/{order}`): importe fijo o porcentaje, con motivo obligatorio, visible para cualquier usuario con permiso de cobro (mismo rol que ya podía cobrar). Queda registrado en la auditoría con usuario, fecha y motivo.
- Orden de cálculo fijado: `Subtotal → + Cargo por servicio (sobre subtotal) → − Descuento (sobre subtotal + servicio) → Total`. El descuento nunca deja el total por debajo de cero.
- El descuento no se puede aplicar ni quitar una vez que la cuenta ya tiene algún pago confirmado (se bloquea con un mensaje explícito en vez de permitir un estado inconsistente).
- `Order::total()` ahora incluye el cargo por servicio y el descuento; `Order::subtotal()` es la suma de líneas vigentes sin ninguno de los dos. Actualizados los tickets internos (precuenta, comprobante de pago, ticket de compra) para mostrar subtotal, cargo por servicio y descuento como líneas separadas antes del total.
- La división de cuenta (`SplitService`) reparte el cargo por servicio y el descuento proporcionalmente entre las cuotas, para que la suma de las cuotas siga dando el total real de la cuenta.
- No se tocó nada de IVA/SIFEN: sigue pendiente de validación fiscal externa (ver `docs/OPEN_QUESTIONS.md`).
- 292 pruebas, 1192 aserciones, 0 fallos.

## 3.4.19 — 2026-12-03
- **N+1 e índices** (mejora D): `Model::preventLazyLoading()` activo en local y pruebas (nunca en producción): cualquier relación accedida sin eager loading ahora rompe la prueba correspondiente en vez de ejecutar una consulta extra en silencio.
- Corregidos 9 accesos sin eager loading reales encontrados al activarlo: comanda de cocina (`items.orderItem.product.translations`), saldo de pedidos tras un pago (`payments.refunds` en `PaymentService`, `SplitService`), métodos de pago en caja y pago rápido (`.translations`), y la grilla de mesas del POS (`activeSession.activeOrders.items.modifiers`, que antes cargaba una relación `orders` que el código ni usaba).
- Corregido un N+1 real que `preventLazyLoading()` **no** podía detectar por sí solo (no es una relación Eloquent): la grilla de mesas consultaba `service_requests` **una vez por mesa** para la campana de atención; ahora es una sola consulta para toda la grilla.
- Encontrado y corregido un costo repetido en `HasTranslations::translate()`: cuando un modelo no tiene ninguna traducción cargada, ya no consulta el idioma de respaldo de la instalación (antes se repetía esa consulta por cada fila sin traducciones de un listado).
- Nuevos índices `payments.confirmed_at` y `order_items(product_id, added_at)` para los reportes de ventas, que filtran por fecha y producto fuera del índice compuesto existente.
- Eliminado `PrintService::failedCountFor()`, código muerto sin uso desde la Opción A.
- Nuevas pruebas de regresión (`NPlusOneSafetyTest`) que fijan el número de consultas de las páginas de mayor tráfico (mesas del POS, tablero de cocina, cobro) al crecer la cantidad de filas, para detectar un futuro N+1 sin que nadie lo note.
- Se intentó además cachear `RestaurantProfile::current()` por petición para evitar sus consultas repetidas, pero rompía pruebas que verifican cambios de configuración entre una llamada a Livewire y una petición HTTP separada dentro del mismo test; se revirtió esa parte por el riesgo de servir datos desactualizados, y se dejó únicamente el arreglo seguro en `HasTranslations`.
- 282 pruebas, 1163 aserciones, 0 fallos.

## 3.4.18 — 2026-12-03
- **CI mínima** (mejora F): nuevo workflow `.github/workflows/ci.yml` en GitHub Actions. En cada push y pull request a `main` ejecuta, sobre SQLite y sin servicios externos: `pint --test`, `php artisan test`, `npm run build` y un smoke test de instalación (migrar, sembrar, enlazar `storage`, crear un administrador y correr `php artisan app:preflight`) para detectar migraciones o seeders rotos antes de que lleguen a una instalación real.
- Sin Redis, MySQL ni Node más allá de lo que ya usa el proyecto en desarrollo.
- Validado localmente con variables de entorno aisladas (sin tocar `.env` ni la base de datos de desarrollo) antes de confiar en el workflow.

## 3.4.17 — 2026-12-03
- **Seguridad operativa** (mejora E): límites de peticiones por contexto en vez de un único `throttle:60,1` global.
  - Portal público (`/mesa/{token}/*`): nuevo limitador `portal`, 60 req/min por **IP + código de mesa**. Un cliente abusando del QR de una mesa ya no agota el límite de otras mesas que comparten la misma red Wi-Fi.
  - Exportaciones de reportes (`xlsx`/`pdf`): nuevo limitador `exports`, 10/min por usuario, para que una exportación pesada en bucle no afecte al resto del panel.
- Corregido un bug real de subida de archivos: Livewire aceptaba por defecto cualquier tipo de archivo hasta 12 MB en el almacenamiento temporal, lo que **rechazaba cualquier PDF de menú de más de 12 MB** aunque `/settings` permita hasta 100 MB. Nuevo `config/livewire.php` restringe el paso temporal a `jpg,jpeg,png,webp,pdf` hasta 100 MB; el límite real por campo (logo/portada/foto 2 MB, menú 100 MB) sigue en cada formulario.
- El login ya tenía límite propio por email + IP (5 intentos, bloqueo de 60 s); no se modificó.
- 3 pruebas nuevas (límite del portal por mesa, límite de exportaciones, subida de PDF grande) y una prueba existente ajustada a la validación más temprana; suite en verde (279 pruebas, 1151 aserciones).

## 3.4.16 — 2026-12-03
- **Concurrencia y dinero** (mejora C): auditados los servicios que mueven dinero o stock para que un doble toque o un reintento de red nunca dupliquen el efecto.
- `DigitalOrderService::submit()` ahora bloquea la sesión de mesa dentro de la transacción antes de revisar si el pedido ya existe; dos envíos casi simultáneos del mismo carrito ya no pueden crear pedidos duplicados ni enviar dos veces a cocina.
- `RefundService::refundItem()` bloquea el pago candidato dentro de la transacción antes de recalcular el saldo reembolsable; dos reembolsos parciales simultáneos sobre el mismo pago ya no pueden superar el importe cobrado.
- `CancellationService::cancel()` bloquea la línea del pedido dentro de la transacción antes de validar su estado; dos cancelaciones simultáneas sobre la misma línea ya no pueden devolver el mismo stock dos veces.
- 2 pruebas nuevas que documentan estas protecciones; suite en verde (276 pruebas, 1075 aserciones).

## 3.4.15 — 2026-12-03
- **Polling más liviano** (mejora B): campana de atención y panel `/attention` de 2 s a 8 s, KDS de 5 s a 10 s, mesas de 15 s a 20 s y estado del portal de 10 s a 12 s. Todos los `wire:poll` pasan a `.visible`, así se pausan cuando la pestaña no está activa.
- **Impresión desacoplada de las transacciones de dinero/pedido** (mejora A): el envío a la impresora ya no ocurre dentro de la transacción que crea la comanda, confirma el pago o cancela una línea; ahora se despacha después, vía el job `App\Jobs\SendPrintJob` (`ShouldQueue`).
- Si la impresora falla, el job se reprograma solo con backoff creciente (1 s, 5 s, 10 s) hasta agotar 4 intentos antes de marcarse como Fallido definitivo.
- Nuevo estado interno **Enviando** (`PrintJobStatus::Sending`) usado como reserva atómica: evita que un worker de colas y el cron `app:process-print-queue` impriman el mismo trabajo dos veces si corren al mismo tiempo.
- Corregido un bug real de Eloquent: tras la reserva atómica, el modelo en memoria quedaba desactualizado y un segundo intento fallido no guardaba el nuevo estado (quedaba trabado en "Enviando"). Se corrige refrescando el modelo tras reservar el trabajo.
- Sin Redis ni Reverb: sigue funcionando con `QUEUE_CONNECTION=database` y el cron existente; un `php artisan queue:work` opcional acelera reintentos pero no es obligatorio.
- 6 pruebas nuevas; suite en verde (274 pruebas, 1068 aserciones).

## 3.4.14 — 2026-12-03
- Corregida la opción "Unir mesas" en `/pos/tables`: ahora muestra una lista de tarjetas táctiles grandes con las mesas abiertas disponibles para unir, en vez de un `<select>` pequeño que pasaba desapercibido.
- Se agrega un mensaje claro cuando no hay otra mesa abierta con la que unir (antes se veía como una lista vacía).
- Nuevas claves `dining.merge.pick_target` y `dining.merge.no_candidates` (ES/EN/KO).

## 3.4.13 — 2026-12-01
- Cada comanda enviada a cocina (mozo, admin o pedido digital confirmado) sale automáticamente a la impresora de cocina de `/settings/printers` si es de red o bridge.
- El estado de impresión de la comanda en `/kitchen` refleja el resultado real (Impreso/Fallido) y se actualiza también al reintentar desde la cola.
- **Reimprimir** en `/kitchen` ahora envía la copia (marcada COPIA/REIMPRESIÓN) a la impresora; sólo abre el diálogo del navegador si no hay impresora directa. El botón **Imprimir** del navegador sigue disponible.
- Si la impresora falla, la comanda queda guardada y visible en KDS. Corregidas las claves de traducción de los avisos de impresión de cocina.
- 4 pruebas nuevas; suite en verde (269 pruebas, 1045 aserciones).

## 3.4.12 — 2026-12-01
- Nuevo **N.º de carta** en productos (alfanumérico, hasta 20 caracteres, único y opcional; se guarda en mayúsculas). Los platos existentes quedan sin código.
- Se guarda como snapshot en líneas de pedido y comandas, por lo que un cambio posterior del código no altera pedidos ya enviados.
- Visible como badge `#20` en catálogo (con búsqueda por código), vista previa, POS, portal, carrito, estado del pedido, "Mi consumo", cocina (KDS) y cobro.
- Impreso como `[N.º de carta / 메뉴 번호 20]` en comanda, precuenta, comprobante, ticket de compra y cola térmica (incluido el aviso de anulación).
- 3 pruebas nuevas; suite en verde (264 pruebas, 1031 aserciones).

## 3.4.11 — 2026-12-01
- `/cash/orders` ahora incluye las cuentas saldadas (Abierta/Pagada/Cerrada) con estado **Saldada** y acciones de impresión.
- Cuenta saldada ofrece **Comprobante de pago** (uno por pago, o desplegable si hay varios) y **Ticket de compra** con el detalle de artículos y pagos.
- Nueva ruta `/cash/orders/{order}/ticket` (`charge`), protegida: rechaza cuentas con saldo pendiente. El ticket usa la vista térmica compartida, textos ES/KO y los parámetros de `/settings/sales-print`.
- 4 pruebas nuevas; suite completa en verde (261 pruebas, 1018 aserciones).

## 3.4.10 — 2026-12-01
- Todas las impresiones térmicas (comprobante, precuenta y comanda) salen en español y coreano: etiquetas del sistema y nombres de platos/adicionales con respaldo del snapshot del pedido.
- Vista compartida `components/print/document.blade.php`: papel, copias, tamaño de letra, intensidad, auto-print, logo, dirección, teléfono, código de barras y pie respetan `/settings/sales-print` en los tres comprobantes; la estación de cocina sólo fija su ancho de papel.
- El comprobante de cobro y la precuenta ahora incluyen líneas de productos con SKU real (`P-{id}`), desglose de impuestos, cotizaciones del día, cajero y vendedor según los interruptores activos.
- Nuevos controles **Imprimir en español y coreano** y **UTF-8 en impresora térmica**; la vista previa usa datos reales del restaurante, catálogo y tasas, sin códigos de traducción sin resolver.
- ESC/POS mantiene CP437 por defecto y ofrece UTF-8 opcional para impresoras que lo soporten; no se promete impresión coreana en hardware no verificado.
- 6 pruebas nuevas; suite completa en verde (257 pruebas, 1000 aserciones).

## 3.4.9 — 2026-11-30
- Páginas de error propias para 403, 404, 419, 429, 500 y 503: identidad, logo y colores del restaurante, textos claros en ES/EN/KO y acciones según el contexto (portal, personal o invitado).
- Se eliminaron los mensajes genéricos "This action is unauthorized." y el 404 de Laravel; el portal muestra un aviso sobre el código QR sin revelar motivos de revocación.
- Los códigos HTTP, permisos, rate limits y respuestas JSON no cambian; las vistas no muestran mensajes de excepción ni stack traces.
- Botones de recuperación de 48 px, diseño responsive y respeto a `prefers-reduced-motion`; 8 pruebas nuevas, suite en verde (251 pruebas, 957 aserciones).

## 3.4.8 — 2026-11-28
- Dashboard: la tarjeta **Sistema** con el monograma LR se reemplazó por una firma discreta tipo marca de agua, centrada y pequeña, con el texto "Desarrollado por Leo Systems" y el enlace al sitio.

## 3.4.7 — 2026-11-28
- Bienvenida del portal: los iconos de los accesos y las flechas ya no tienen fondo ni círculo, solo el glifo centrado; se mantiene el estilo de tarjetas y los textos.

## 3.4.6 — 2026-11-28
- Rediseño del bloque de accesos de la bienvenida del cliente (`/mesa/{token}`): tarjetas tipo app con icono, título y subtítulo, flecha, y un mismo estilo glass para menú, consumo y PDF.
- Corregido el centrado de los iconos del portal: Bootstrap Icons desplaza el glifo con `vertical-align`; ahora el icono se centra como grid dentro del tile.
- Nuevos textos `portal.welcome.bill_hint` y `portal.welcome.pdf_hint` (ES/EN/KO); se reutiliza `portal.welcome.menu_hint`.

## 3.4.5 — 2026-11-28
- Fase 16: guards automáticos de seguridad (sin tenancy, archivos privados no servidos, throttle del portal, QR revocado, inactivos sin sesión, auditoría sin secretos y permisos por rol).
- Guards de preparación móvil: viewport táctil, PWA del portal, service worker, objetivos táctiles, responsive y apertura segura del PDF.
- Documentación final: `SECURITY.md`, `TESTING_STRATEGY.md`, `PRUEBAS_REALES.md` y `CHECKLIST_PRODUCCION.md` con el estado real de lo verificado y lo pendiente.
- 13 pruebas nuevas; suite completa en verde (243 pruebas, 909 aserciones). La fase sigue abierta hasta completar hardware, dominio y piloto.

## 3.4.4 — 2026-11-28
- Fase 15 de Smart Dining: tabla `digital_events` con eventos reales (visita por QR, pedido enviado, confirmación por personal y solicitudes de atención).
- Reporte `/reports/digital` (`view-reports`) con rango de fechas, KPI de visitas/pedidos/solicitudes/conversión y tablas por día, mesa, tipo de solicitud y estado de pedido.
- Los eventos de pedido y confirmación se registran dentro de su transacción; reintentos y duplicados no generan eventos extra.
- Sin visitas a páginas ni importes cobrados: la caja y los pagos conservan sus propios reportes.
- Traducciones ES/EN/KO, 6 pruebas nuevas y documentación en `ai/PHASES/PHASE_15.md` y `docs/SMART_DINING.md`.

## 3.4.3 — 2026-11-28
- Rediseño premium de la bienvenida `/mesa/{token}`: cabecera con marca y tagline, hero editorial con halo, ornamentos y tipografía display, y CTA con icono y flecha.
- Tarjetas de atención con icono, título, descripción y flecha, con estados hover/active y disposición de 3 columnas en tablet.
- Animación de entrada sutil que respeta `prefers-reduced-motion`; se conservan colores del restaurante, portada, idiomas y toggles.
- Traducciones ES/EN/KO para los nuevos textos y prueba que verifica la estructura de la bienvenida.

## 3.4.2 — 2026-11-28
- Nueva campana de atención sin recargar la página, actualizada cada 2 s, en el POS (**Mesas** `/pos/tables` y sesión `/pos/session`) y en la barra superior del panel admin: muestra las solicitudes pendientes de los clientes, enlaza a `/attention`, visible para roles con `view-service-requests` (incluye mozos); también la lista `/attention` se refresca cada 2 s.
- Reproduce un sonido de notificación (Web Audio API, sin archivos) cuando llega una nueva solicitud de atención; el sonido se desbloquea con la primera interacción del usuario.
- 3 pruebas nuevas: campana visible en `/pos/tables` y `/pos/session`, badge oculto sin pendientes y evento `attention-new` al aumentar pendientes.

## 3.4.1 — 2026-11-28
- Menú en PDF incluido como archivo estático en `public/menus/menu.pdf` (~72 MB), listo para migrar con el proyecto.
- Botones **Ver menú PDF** en la bienvenida y en el menú digital; el visor nativo del navegador da paginación y zoom.
- Sección **Menú en PDF** en `/settings` para subir/reemplazar el PDF (sólo PDF, hasta 100 MB), ver el actual y auditar el cambio.
- Configuración de ruta y límite en `config/restaurant.php` y disco `menu_pdf` en `config/filesystems.php`.
- Guía `docs/MENU_PDF.md` y 3 pruebas nuevas (archivo/enlaces, reemplazo y rechazo de no-PDF).

## 3.4.0 — 2026-11-28
- Vista **Ver mi consumo** en `/mesa/{token}/cuenta`: artículos, total y equivalentes en PYG, USD y BRL con tasas guardadas; resumen comercial, no fiscal.
- Fase 14 de Smart Dining: manifiesto PWA por mesa y botón opcional **Instalar menú** (`beforeinstallprompt`), sin instalación automática.
- Service worker del portal que guarda recursos estáticos y respaldo, sin cachear pedidos, pagos ni datos del cliente.
- Pantalla `/settings/smart-dining` para activar servicios, elegir modalidad de pedidos, personalizar bienvenida y portada, y configurar la firma **Powered by Leo Systems**.
- `portal_enabled` desactiva el portal por completo; subida y eliminación de portada con validación, autorización y auditoría.
- Traducciones ES/EN/KO y 8 pruebas nuevas; suite completa en verde (217 pruebas, 756 aserciones).

## 3.3.0 — 2026-11-28
- Fase 13 de Smart Dining: solicitudes de mozo, cuenta y asistencia desde el portal del cliente.
- Panel `/attention` con tarjetas por mesa, tiempo transcurrido y acciones **Atender** / **Finalizar**, con polling de 10 s.
- Badge de pendientes en la barra superior, acceso desde el dashboard e indicador en las mesas del POS.
- Control de duplicados por mesa/tipo y por visitante, con auditoría de creación, atención y finalización.
- Traducciones ES/EN/KO y pruebas de creación, duplicados, ciclo de atención y permisos.

## 3.2.0 — 2026-11-28
- Fase 12 de Smart Dining: carrito del cliente con cantidades, adicionales, observaciones y revisión antes de enviar.
- Pedidos digitales con modalidad de confirmación por personal o envío directo a cocina, e idempotencia por visitante/carrito/hora.
- Precios siempre recalculados en servidor desde el catálogo; ningún pedido digital crea pagos ni modifica saldo de caja.
- Botón **Confirmar pedido digital** en el POS y pantalla de estado con polling.
- `orders.source`, `digital_status`, `digital_reference` y `restaurant_profiles.smart_dining_settings`.
- Pruebas de carrito, idempotencia, confirmación, envío directo y ausencia de pagos.

## 3.1.0 — 2026-11-28
- Fase 11 de Smart Dining: portal público `/mesa/{token}` y menú digital `/mesa/{token}/menu`, sin cuenta ni app para el cliente.
- Validación de QR activo y mesa válida; token inválido o revocado devuelve 404.
- `customer_sessions` para identidad anónima, idioma y contador de escaneos por visita.
- Layout `portal` móvil-first con colores del restaurante y firma **Powered by Leo Systems** enlazada a `https://leo-systems-py.com`.
- Menú con categorías, búsqueda, fotos, precios y adicionales, reutilizando `products` y `translations`.
- Pruebas de QR válido/inválido, menú, traducciones y escaneos.

## 3.0.0 — 2026-11-28
- Inicio del módulo **Leo Smart Dining Experience**, con fases 10 a 16 planificadas en `ROADMAP.md` y documentación específica en `docs/SMART_DINING.md`.
- Fase 10 implementada: tabla `table_qr_codes`, token seguro por mesa, generación individual y masiva, descarga PNG con logo del restaurante, PDF imprimible, revocación/regeneración e historial de escaneos.
- Nueva dependencia justificada: `endroid/qr-code` ^6.0 para generación QR con corrección de errores.
- `PdfDocument` ahora puede incrustar imágenes PNG en los PDF generados.
- Pruebas de token, regeneración, generación masiva, revocación, PNG/PDF y permisos.

## 2.12.2 — 2026-11-28
- Quitado el acceso **Mesas** del sidebar para reducir la cantidad de enlaces.
- Nuevo botón **Mesas** en **Salones y mesas** (`/dining/areas`), junto a **Nuevo salón**, para ir a administrar las mesas (`/dining/tables`).

## 2.12.1 — 2026-11-28
- Añadido el botón **Imprimir precuenta** en el pie del ticket del POS, disponible para mozos y roles con permiso de cobro.
- La reimpresión de la última precuenta se ofrece en el panel **Acciones** y se marca como copia.
- Nuevo permiso `print-precheck` para permitir la impresión sin dar acceso a la caja completa.
- Pruebas de generación desde el POS y de denegación a roles sin acceso.

## 2.12.0 — 2026-11-28
- El ticket del POS permite editar observación y adicionales de una línea pendiente mediante los botones **Observación** y **Adicionales** junto a **Cancelar artículo**.
- Cancelar un artículo ya no exige escribir un motivo: basta la confirmación; se registra un motivo por defecto.
- Al cancelar una línea enviada se envía un aviso a la impresora de cocina de la estación correspondiente.
- Al enviar a cocina se imprime automáticamente en la impresora configurada y se avisa si falló; la comanda sigue visible en KDS.
- Pruebas de edición de línea, cancelación sin motivo y aviso a cocina.

## 2.11.3 — 2026-11-27
- Reemplazado el bloque **Información del entorno** del dashboard por la marca **Desarrollado por Leo Systems** con enlace a `https://leo-systems-py.com`, igual que en el login.
- Actualizadas las pruebas del dashboard que verificaban la fase y las versiones de PHP/Laravel.

## 2.11.2 — 2026-11-27
- El botón de **Impresión de ventas** ahora abre **Impresoras y colas** (`/settings/printers`) en lugar de Ventas detalladas.
- Quitado el acceso **Impresoras y colas** del sidebar para reducir la cantidad de enlaces; se accede desde **Impresiones**.
- Renombrado el enlace del sidebar de **Impresión de ventas** a **Impresiones** (en ES; `Printing` en EN e `인쇄` en KO).

## 2.11.1 — 2026-11-27
- Corregido el sidebar: los enlaces padre **Configuración** y **Reportes** ya no se resaltan junto a sus submenús. Ahora solo se marca el enlace de la ruta actual.
- Prueba de regresión que verifica un único enlace activo en `/settings/printers` y `/reports/sales`.

## 2.11.0 — 2026-11-27
- Nuevo módulo **Impresoras y colas** (`/settings/printers`) con CRUD de impresoras de caja/cocina, conexión por IP (ESC/POS TCP 9100), bridge local o navegador, papel, copias, prueba y reintentos.
- `KitchenService` encola la comanda por estación y `PaymentService` encola el comprobante al cobrar. Si la impresión falla, la comanda y el pago quedan registrados y el error se muestra en la cola y en el KDS.
- Comando `app:process-print-queue` para reintentar trabajos pendientes sin Redis.
- Impresora objetivo documentada: Laimonton RP331A 80 mm 250 mm/s para caja y cocina.
- SIFEN QR sigue bloqueado y la impresión automática del navegador no se presenta como impresión silenciosa.
- Pruebas de configuración, encolado y fallo de red.

## 2.10.0 — 2026-11-27
- Nuevo módulo **Impresión de ventas** en `Configuración → Impresión de ventas` (`/settings/sales-print`).
- Configuración persistida de papel (80/58 mm), copias (1–3), tamaño de letra, intensidad, bloques del ticket, mensajes, impresión automática y vista previa en vivo.
- El comprobante de pago aplica la configuración guardada (papel, tipografía, copias, logo, equivalencias, barcode y mensajes).
- Impresora objetivo declarada: Laimonton RP331A 80 mm 250 mm/s (caja y cocina).
- SIFEN QR se muestra bloqueado y desactivado; la impresión automática usa el diálogo del navegador, sin prometer impresión silenciosa.
- Documentado en `docs/PRINTING_SYSTEM.md` y `docs/MANUAL.md`; añadidas pruebas del módulo y del comprobante.

## 2.9.15 — 2026-11-27
- Añadido el historial de turnos en `/cash`: lista desplegable de los últimos turnos con estado, fecha, cantidad de pagos y recaudado por moneda.
- Añadida la tabla de turnos registrados en `/reports/cash`, con importes recaudados por moneda, neto y botón para seleccionar cualquier turno y ver su detalle.
- Pruebas actualizadas para ambos historiales.

## 2.9.14 — 2026-11-27
- Rediseñado `/reports/cash`: encabezado del turno con estado y datos de apertura/cierre, KPIs (bruto, reembolsos, neto y pagos), tarjetas de arqueo por moneda con indicador de cuadre/diferencia, desglose por método de pago y últimos pagos.
- Reutilizados los estilos del reporte de ventas y añadidos componentes visuales específicos del arqueo.
- Nueva prueba que verifica el encabezado, las tarjetas de arqueo y los pagos recientes.

## 2.9.13 — 2026-11-27
- Reemplazada la exportación CSV de ventas por **XLSX** y **PDF**.
- Nuevo `XlsxExporter` (ZipArchive + SpreadsheetML): cuatro hojas con importes numéricos y formato contable, sin dependencias externas.
- Nuevo `PdfDocument` (Helvetica/WinAnsi): informe PDF A4 apaisado con KPIs, tablas y pie de marca, sin dependencias externas.
- Rutas `reports.sales.export.xlsx` y `reports.sales.export.pdf`; el CSV quedó eliminado.
- Pruebas que validan la estructura del XLSX y del PDF generado.

## 2.9.12 — 2026-11-27
- Rediseñada la vista previa del catálogo: texto actualizado, badge de solo lectura, barra de herramientas y selector de **4 / 5 / 6 / 8 tarjetas por fila**.
- Rediseñado el panel de caja: tarjetas por moneda con fondo, pagos y total esperado, lista de cuentas pendientes con acceso directo al cobro y campos de fondo/contado con sufijo de moneda.
- Nuevas pruebas para el selector de columnas y el resumen del turno.

## 2.9.11 — 2026-11-27
- Actualizado el texto de marca del login en español, inglés y coreano.
- El pie del login ahora dice **Desarrollado por Leo Systems** y enlaza a `https://leo-systems-py.com`.
- Eliminada la etiqueta “Instalación individual” de la pantalla de acceso.

## 2.9.10 — 2026-11-27
- Reemplazado el preloader oscuro animado por una pantalla clara y minimalista: logo, nombre del restaurante y una barra de progreso fina.
- Duración reducida de 1100 ms a 700 ms, con transición de salida más rápida.
- Actualizada la prueba del layout que verificaba el texto anterior del preloader.

## 2.9.9 — 2026-11-27
- Botón **Cobrar** del POS abre un modal de cobro rápido sin salir de la mesa (solo roles con permiso `charge`: administrador, gerente y cajero).
- El modal reutiliza `PaymentService`, admite efectivo en Gs./US$/R$ y avisa al POS al registrar el pago para refrescar el ticket y el saldo.
- Tras registrar un pago aparece **Imprimir comprobante**, que abre el comprobante de pago en una pestaña nueva.
- La factura fiscal y la impresión automática quedan documentadas como configuración futura; no se activa SIFEN sin homologación.
- Nuevas pruebas de apertura, permisos y cobro desde el modal.

## 2.9.8 — 2026-11-27
- Rediseñado el bloque **Saldo equivalente** del checkout: tres tarjetas con código de moneda, nombre y valor, destacando la moneda base del pedido.
- Los campos de efectivo ahora muestran solo el nombre de la moneda (`Guaraní paraguayo (Gs.)`, `Dólar estadounidense ($)`, `Real brasileño (R$)`), sin el prefijo “Efectivo recibido”.

## 2.9.7 — 2026-11-27
- Rediseñada `/settings/exchange-rates`: dos tarjetas principales para cargar **Dólar → Guaraní** y **Real → Guaraní**, con vista previa en vivo (100 unidades y tasa inversa) y la cotización vigente.
- El formulario general y el probador de conversión quedan en un panel **Otras monedas y conversiones**, cerrado por defecto.
- Las cotizaciones rápidas guardan la tasa con su fecha, usuario y auditoría, y evitan duplicados por moneda y fecha.
- Actualizado el manual de monedas y añadida prueba de las dos tarjetas.

## 2.9.6 — 2026-11-27
- El cobro en efectivo muestra tres campos simultáneos (Gs., US$ y R$) sin necesidad de seleccionar la moneda primero.
- `PaymentService::confirmCashBundle()` registra las tres monedas en una transacción, guarda cada tasa, aplica el saldo en orden PYG → USD → BRL y calcula el vuelto por moneda.
- El saldo pendiente y su equivalente en las tres monedas se muestran en el checkout.
- El importe a pagar ya no aparece como `958000.0000`: se muestra formateado (`Gs. 958.000`) y los importes de entrada se limpian de ceros sobrantes.
- El saldo se refresca en la misma petición tras registrar un pago.
- Nueva prueba de cobro multi-moneda.

## 2.9.5 — 2026-11-27
- Corregido el ticket que no reflejaba el artículo recién agregado hasta recargar o agregar otro: se invalidan las propiedades computadas `session` y `order` tras cada cambio.
- Aplica también a cancelaciones, envío a cocina, traslado, unión y pedido/cancelación de cuenta.
- Añadida prueba de regresión que comprueba que el artículo aparece en la misma petición.

## 2.9.4 — 2026-11-27
- Corregido el listener global de notificaciones: ahora se enlaza aunque Livewire ya esté inicializado y después de navegaciones `wire:navigate`.
- Confirmación inmediata al agregar un producto desde el POS, con deduplicación para no mostrar dos avisos del mismo artículo.
- Optimizado el alta de productos: menos consultas al catálogo, reutilización del producto ya cargado y cálculo de precios sin consultas innecesarias de adicionales.
- Sondeo del ticket reducido de 15 a 30 segundos y limitado a pestañas visibles.
- Líneas del ticket y cuerpo del panel compactados para caber más artículos en tablet.
- Prueba de regresión que verifica el aviso al agregar un producto.

## 2.9.3 — 2026-11-27
- Reemplazada globalmente la paginación por defecto de Livewire (Tailwind) por una vista propia con iconos Bootstrap, sin SVG desproporcionados.
- Texto de paginación traducido al español, inglés y coreano: “Mostrando 1–12 de 74 resultados”.
- Botones de paginación de al menos 44 px y estilo coherente con el resto del panel.
- Añadida prueba de regresión para listas paginadas.

## 2.9.2 — 2026-11-27
- Formato de cantidades global sin ceros decimales sobrantes (`1.0000` → `1`) en ticket, cocina, caja, inventario, reportes, impresión y CSV.
- Formato monetario fijo en toda la app: miles con punto y decimales con coma (`Gs. 1.000`, `$ 1,00`, `R$ 1,00`), independientemente del idioma de la interfaz.
- Importes de reportes que antes se mostraban crudos ahora usan el formato de moneda base.
- Corregido el índice de `/docs`: conserva los slugs y ya no genera enlaces `/docs/0` que daban 404.
- Pruebas ampliadas a 161 casos.

## 2.9.1 — 2026-11-27
- Compactado el pie del ticket del POS: traslado, unión, borradores y avisos quedan dentro de un panel desplegable **Acciones**.
- Añadida una barra resumen fija en tablet con mesa, ocupantes, cantidad, último artículo y total, siempre visible al cargar productos.
- Reducidos paddings y tamaños del pie y de las líneas del ticket en pantallas pequeñas, manteniendo botones de al menos 44 px.
- Actualizada la documentación del manual y las pruebas del POS.

## 2.9.0 — 2026-11-26
- Importado el menú real de Restaurante DAM desde `DAM MENU NOVO(A).pdf`: 13 categorías, 74 platos y precios en PYG.
- Extraídas 62 fotos de plato del PDF, guardadas en `storage/app/public/products/dam/` y vinculadas a los productos.
- Añadido `php artisan app:import-dam-menu` con opción `--replace` para desactivar el catálogo de demostración.
- Nombres y descripciones en español, inglés y coreano; el texto coreano se transcribió manualmente porque el PDF no lo expone.
- Documentado el proceso y las advertencias en `docs/DAM_MENU_IMPORT.md`, accesible desde `/docs`.
- Pruebas ampliadas a 158 casos.

## 2.8.4 — 2026-11-26
- Fase 09 implementada en software: checklist de producción, matriz de pruebas reales y plan de rollback.
- Añadido el comando `php artisan app:preflight` para verificar entorno, base de datos, storage, assets, usuarios y fiscal.
- Creado el visor interactivo de documentación en `/docs`, accesible desde el menú de usuario bajo **Mi perfil**.
- El visor incluye búsqueda, índice por sección, copia de bloques de código e impresión.
- Manual y guía rápida actualizados con el visor, la fase final y las verificaciones.
- Pruebas ampliadas a 155 casos, 457 aserciones, 0 fallos.
- Pendiente de evidencia real: tablets, impresoras, dominio, respaldo en servidor y piloto.

## 2.8.3 — 2026-11-26
- Añadido `docs/MANUAL.md`: manual completo por rol, módulos, flujos y solución de problemas.
- Añadido `docs/GUIA_RAPIDA.md`: pasos esenciales en una página para uso diario en tablet.
- El README enlaza ambos documentos y el contenido del paquete los incluye.

## 2.8.2 — 2026-11-26
- Corregido el preloader al navegar con `wire:navigate`: ahora se reinicia y se retira en cada navegación SPA.
- Corregido el orden de CSS: Bootstrap se importa dentro de `app.css`, por lo que los botones `btn-primary` respetan los colores de `/settings` en lugar de usar el azul por defecto.
- Vista `/pos/tables` rediseñada: resumen de salón, tarjetas de mesa premium, número grande, acciones principales amplias y herramientas táctiles.
- Pruebas ampliadas a 151 casos, 447 aserciones, 0 fallos.

## 2.8.1 — 2026-11-26
- Botones globales con estilo glass translúcido que respeta los colores configurados en `/settings`.
- Sidebar rediseñado con identidad de cocina: rail de marca, textura, iconos en losetas y elemento activo con resplandor.
- Preloader de bienvenida con olla/humo animados, marca del restaurante, barra de progreso y opción de salto.
- El preloader se muestra una sola vez por sesión de navegador.
- Barra superior de progreso durante peticiones Livewire.
- Pruebas ampliadas a 150 casos, 443 aserciones, 0 fallos.

## 2.8.0 — 2026-11-26
- Fase 08 completada: reportes diarios, de ventas y de caja con totales DECIMAL conciliados.
- Reporte de ventas por producto, método de pago y usuario, con filtros de fecha y exportación CSV.
- Resumen de caja por turno con fondo inicial, contado y diferencia por moneda.
- Roles: Administrador/Gerente ven todos los reportes; Cajero solo el resumen de caja.
- Adaptador fiscal aislado y deshabilitado por defecto, sin endpoints, XML, CDC ni firma inventados.
- Documentación del adaptador y ADR-0007; precuenta sigue siendo no fiscal.
- Pruebas ampliadas a 149 casos, 438 aserciones, 0 fallos.

## 2.7.2 — 2026-11-26
- Corregido el error de Livewire en `/cash/orders/{order}`: el componente tenía dos elementos raíz.
- Botones con estilo premium: gradientes, sombras suaves, hover/active táctil y variantes alineadas a la marca.
- Eliminado el subrayado del sidebar y del enlace de marca.
- Añadida prueba de regresión que renderiza el checkout por HTTP.

## 2.7.1 — 2026-11-26
- Corregido el cierre de mesa: ahora permite cerrar cuando la cuenta está saldada, aunque tenga artículos.
- Confirmaciones propias del sistema: se sustituyó el `confirm()` del navegador por un modal táctil de la app.
- Corregida la aplicación de colores del panel: las variables dinámicas se cargan ahora después de los assets de Vite.
- Eliminado `public/hot` obsoleto, que hacía que el panel cargara estilos y JS de un servidor Vite inexistente.
- Corregidas las URLs de imágenes: logo y fotos usan rutas relativas `/storage/...` aunque `APP_URL` apunte a otro host.
- Manifest e iconos PWA usan rutas relativas para funcionar desde cualquier dominio de acceso.

## 2.7.0 — 2026-11-26
- Notificaciones tipo noty: toasts laterales, no invasivos, con posición y duración configurables desde Configuración.
- Dashboard universal para todos los roles: sin datos de dinero, con accesos rápidos grandes y información operativa común.
- Fase 07 completada: manifest PWA con branding, iconos 192/512, service worker y página offline.
- Indicador online/offline en panel y POS.
- Borradores locales en IndexedDB marcados como NO enviados a cocina; sin sincronización automática para evitar duplicados.
- Pruebas ampliadas a 137 casos, 399 aserciones, 0 fallos.

## 2.6.1 — 2026-11-26
- Corregido el estado de las fases en el dashboard: 00–06 completadas y 07 activa.
- Eliminado del sidebar el item “Pedidos” deshabilitado con etiqueta “Fase 4”; los pedidos se gestionan desde POS y Caja.
- Limpiadas las claves de traducción de fases obsoletas.
- Añadida prueba de regresión para el estado del dashboard.

## 2.6.0 — 2026-11-26
- Fase 06 completada: cancelaciones, devoluciones, reembolsos e inventario opcional.
- Cancelación de artículos con motivo y usuario; las líneas enviadas nunca se borran.
- Devolución de platos servidos con reembolso vinculado al pago original y límite de importe.
- Pagos pasan a `partially_refunded` o `refunded`; el saldo del pedido descuenta reembolsos.
- Historial por pedido con eventos de cancelación, devolución, reembolso y stock.
- Inventario global opcional con control por producto, movimientos y reposición en devoluciones.
- Reimpresión y cancelación visibles en KDS.
- Pruebas ampliadas a 131 casos, 375 aserciones, 0 fallos.

## 2.5.0 — 2026-11-26
- Fase 05 completada: turnos de caja, precuenta, pagos y división de cuentas.
- Arqueo de caja por PYG/USD/BRL con fondo inicial, contado y diferencia.
- Pagos mixtos y parciales con moneda recibida, tasa aplicada, importe base y vuelto.
- Idempotencia por pago para impedir duplicados por doble clic o reintento.
- Bloqueo del pedido durante el cobro para rechazar pagos que superen el saldo.
- Precuenta térmica no fiscal y comprobante interno de pago imprimibles.
- División por ocupante, producto o importe manual con reparto de sobrantes y saldo por comensal.
- Enlace de caja desde el ticket del POS para roles autorizados.
- Pruebas ampliadas a 113 casos, 340 aserciones, 0 fallos.

## 2.4.0 — 2026-11-26
- Fase 04 completada: estaciones de cocina, comandas incrementales, KDS e impresión.
- Envío a cocina desde el POS con una comanda por estación y numeración consecutiva.
- Protección contra duplicados: solo líneas `draft` se envían; reintentos sin artículos nuevos fallan con mensaje claro.
- KDS con columnas Pendiente/Preparando/Listo, filtro por estación y badge de comandas nuevas.
- Vista de impresión térmica 58/80 mm con marca COPIA/REIMPRESIÓN y confirmación manual o registro de fallo.
- Reimpresión y fallos de impresión auditados; el pedido permanece visible en KDS.
- Seed de estaciones Cocina, Bar y Postres; productos de ejemplo asignados a su estación.
- Pruebas ampliadas a 95 casos, 291 aserciones, 0 fallos.

## 2.3.0 — 2026-11-26
- Fase 03 completada: salones, mesas, sesiones con ocupantes y POS táctil de dos paneles.
- Apertura, traslado y unión de mesas con transacciones, una sola sesión activa y auditoría.
- Pedidos y líneas con snapshots de producto, precio, moneda y adicionales, registrados por hora.
- Ticket persistente con categorías, búsqueda, adicionales, observaciones rápidas y cantidades.
- Layout táctil dedicado con pestañas Ticket/Productos en tablet vertical y móvil.
- Botón "Enviar a cocina" visible pero deshabilitado y marcado como Fase 04.
- Seed opcional `DemoDiningSeeder` con 2 salones y 12 mesas de ejemplo.
- Pruebas ampliadas a 79 casos, 239 aserciones, 0 fallos.

## 2.2.0 — 2026-11-26
- Fase 02 completada: catálogo con categorías, productos con foto, adicionales y stock/costo opcionales.
- Traducciones ES/EN/KO de categorías, productos, grupos y opciones con fallback al idioma base.
- Tasas de cambio por par de monedas, conversión inversa automática y probador de conversión sin guardar.
- Métodos de pago seedados y gestionables (efectivo, tarjeta, PIX, transferencia y otros).
- Vista previa del catálogo con tarjetas táctiles, nombre y precio.
- Servicios `CurrencyService` y `ProductPricingService` con decimales y validación de grupos de adicionales.
- Seed opcional `DemoCatalogSeeder` con platos coreanos de ejemplo.
- Pruebas ampliadas a 59 casos, 178 aserciones, 0 fallos.

## 2.1.0 — 2026-11-26
- Implementada la base real del sistema con Laravel 13, Livewire 4, Volt y Bootstrap 5.
- Fase 00 cerrada con decisiones, estados y preguntas abiertas documentadas; sin prototipo separado.
- Fase 01 completada: configuración white label, logo y colores, autenticación, recuperación de contraseña, roles, sidebar y auditoría.
- Idiomas ES/EN/KO en la interfaz y formato decimal de PYG/USD/BRL sin uso de float.
- Roles fijos con enum y Gates; usuario inactivo sin acceso; comando seguro `app:create-admin`.
- Base MySQL nueva `leo_restaurant_v2`, sin tablas ni campos multi-tenant.
- Panel responsive para desktop y tablet con 33 pruebas automatizadas en verde.

## 2.0.0 — 2026-11-25
- Cambio de producto: instalación individual en dominio propio; ya no es SaaS.
- Eliminado el enfoque multi-tenant y el panel central de restaurantes.
- Simplificada arquitectura a monolito modular Laravel.
- UX táctil como prioridad: ticket a la izquierda y catálogo a la derecha.
- Impresión del navegador/KDS primero; Print Bridge queda como opción futura.
- Offline limitado a recursos y borradores; pagos/caja/fiscal requieren conexión.
- Roadmap reorganizado para priorizar instalación, mesas, pedidos, cocina y caja.

## 1.0.0 — 2026-11-24
- Documentación inicial del producto.
