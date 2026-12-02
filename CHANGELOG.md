# Changelog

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
