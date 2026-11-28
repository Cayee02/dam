# ROADMAP — Leo Restaurant 2.8

## Objetivo

Entregar un sistema web de instalación individual, desplegable en el dominio propio de cada restaurante. La experiencia debe ser táctil, simple y rápida. No construir SaaS ni multi-tenant.

## Estado actual

- Fase 00: completada (definición funcional y decisiones, sin prototipo separado).
- Fase 01: completada (instalación, branding, autenticación, roles, sidebar y auditoría).
- Fase 02: completada (catálogo, traducciones, adicionales, tasas y métodos de pago).
- Fase 03: completada (salones, mesas, sesiones y POS táctil).
- Fase 04: completada (comandas incrementales, estaciones, KDS e impresión).
- Fase 05: completada (caja, precuenta, pagos mixtos y división).
- Fase 06: completada (cancelaciones, devoluciones, reembolsos e inventario).
- Fase 07: completada (PWA, offline limitado y dashboard/notificaciones táctiles).
- Fase 08: completada (reportes conciliados y adaptador fiscal aislado/deshabilitado).
- Fase 09: software, manual y checklist completados; pendiente de pruebas reales con tablet, impresoras, dominio y piloto.

## Fases

- [x] 00 — Definición funcional y base del proyecto (sin prototipo separado)
- [x] 01 — Instalación, configuración, usuarios y permisos
- [x] 02 — Catálogo, idiomas, monedas y métodos de pago
- [x] 03 — Salones, mesas y POS táctil
- [x] 04 — Pedidos, comandas y cocina
- [x] 05 — Caja, precuentas, pagos y división de cuentas
- [x] 06 — Cancelaciones, devoluciones e inventario básico
- [x] 07 — PWA y offline limitado
- [x] 08 — Reportes y módulo fiscal SIFEN
- [ ] 09 — Pruebas reales, instalación y lanzamiento (software listo, evidencia pendiente)
- [x] 10 — Smart Dining: códigos QR de mesa y administración
- [x] 11 — Portal público del cliente y menú digital
- [x] 12 — Carrito y pedidos digitales
- [x] 13 — Solicitudes de atención y panel del personal
- [x] 14 — PWA del cliente, branding y personalización
- [x] 15 — Analytics digital
- [ ] 16 — Seguridad, pruebas y documentación final (software y documentación listos; evidencia real pendiente)

## Fase 00 — Definición y base (completada)

- [x] Confirmar flujos de mozo, caja y cocina.
- [x] Definir layout táctil con ticket a la izquierda y catálogo a la derecha.
- [x] Definir modelo inicial de datos y estados (`docs/STATE_MACHINES.md`).
- [x] Definir instalación individual y variables de entorno.
- [x] Definir roles y permisos mínimos (ADR-0004).
- [x] Documentar dudas de pagos, moneda, impuestos y SIFEN (`docs/OPEN_QUESTIONS.md`).
- [x] Crear proyecto Laravel y estructura modular sencilla.
- [x] Decidir implementación directa sin prototipo separado (ADR-0003).

Salida: decisiones críticas documentadas y proyecto Laravel real iniciado. La validación táctil se mueve a la Fase 03 sobre el POS real.

## Fase 01 — Instalación, configuración y usuarios (completada)

- [x] Instalación en dominio/servidor propio con MySQL 8.
- [x] Configuración inicial: nombre, logo, colores, moneda base, idioma, zona horaria y datos del restaurante.
- [x] Autenticación, recuperación de contraseña y cierre de sesión.
- [x] Roles simples: Administrador, Gerente, Cajero, Mozo y Cocina.
- [x] Sidebar administrativo responsive.
- [x] Auditoría de acciones sensibles.
- [x] Instalador seguro por comando Artisan (`app:create-admin`), sin credenciales por defecto.
- [x] Traducciones ES/EN/KO de la interfaz y formato decimal por moneda.

Salida: una instalación nueva puede configurarse y utilizarse desde el panel después del despliegue inicial.

## Fase 02 — Catálogo, idiomas y monedas (completada)

- [x] Categorías con orden, visibilidad y traducciones ES/EN/KO.
- [x] Productos con foto, precio por moneda, descripción, disponibilidad y orden.
- [x] Grupos de adicionales con mínimo/máximo y opciones con ajuste de precio.
- [x] Stock, costo y unidad como campos opcionales.
- [x] Traducción de catálogo con fallback al idioma base.
- [x] PYG, USD y BRL; tasas por par, conversión inversa y probador de conversión.
- [x] Métodos de pago gestionables desde ajustes.
- [x] Vista previa del catálogo con tarjetas grandes.
- [x] Cálculos monetarios y de adicionales probados con DECIMAL.

Salida: alta y edición sencilla desde panel, catálogo visual validado y cálculos probados. El POS táctil se implementa en la Fase 03.

## Fase 03 — Mesas y POS táctil (completada)

- [x] Salones/áreas y mesas configurables con capacidad y disponibilidad.
- [x] Sesiones de mesa con ocupantes y estados libre/ocupada/cuenta solicitada.
- [x] Apertura, traslado y unión de mesas con confirmación y auditoría.
- [x] Pedidos y líneas con snapshot de nombre, precio, moneda y adicionales, con hora por artículo.
- [x] POS táctil de dos paneles: ticket a la izquierda y catálogo a la derecha.
- [x] Categorías, búsqueda rápida, tarjetas grandes y adicionales/observaciones.
- [x] Adaptación a tablet vertical con pestañas Ticket/Productos.
- [x] 79 pruebas automatizadas en verde.

Salida: el mozo abre mesa, define ocupantes y carga productos con fluidez en tablet. El envío a cocina y la impresión se habilitan en la Fase 04.

## Fase 04 — Pedidos y cocina (completada)

- [x] Guardado de cada línea y hora (Fase 03).
- [x] Envío incremental: solo líneas nuevas, agrupadas por estación.
- [x] Estaciones configurables (Cocina, Bar, Postres) con papel 58/80 mm e impresión opcional.
- [x] Numeración consecutiva de comandas por pedido y estación.
- [x] KDS con columnas Pendiente/Preparando/Listo y badge de comandas nuevas.
- [x] Impresión térmica desde el navegador y marcación de COPIA/REIMPRESIÓN.
- [x] Reimpresión auditada y registro de fallo de impresión sin perder el pedido.
- [x] 95 pruebas automatizadas en verde.

Salida: al agregar otro plato se crea solo una comanda nueva; las anteriores no se duplican. KDS mantiene el pedido aunque falle la impresora.

## Fase 05 — Caja y pagos (completada)

- [x] Turnos de caja con fondo inicial y arqueo por moneda.
- [x] Precuenta imprimible no fiscal y comprobante interno de pago.
- [x] Métodos configurables: efectivo, tarjeta, PIX, transferencia y otros.
- [x] Pagos mixtos y parciales con saldo visible.
- [x] Pago en distintas monedas con tasa aplicada y vuelto.
- [x] Clave de idempotencia para evitar cobros duplicados.
- [x] División por ocupante, por producto o importe manual.
- [x] 113 pruebas automatizadas en verde.

Salida: caja cobra una cuenta con uno o varios medios y concilia el total correctamente.

## Fase 06 — Cancelaciones, devoluciones e inventario básico (completada)

- [x] Cancelación de líneas con motivo, permisos y usuario (borrador y enviadas).
- [x] Artículos confirmados/enviados nunca se borran físicamente.
- [x] Devolución de platos servidos con reembolso vinculado al pago original.
- [x] Límite de reembolso y estados `partially_refunded` / `refunded`.
- [x] Ajuste de stock según política global y por producto.
- [x] Historial por pedido (`order_events`) y auditoría general.
- [x] 131 pruebas automatizadas en verde.

Salida: toda corrección conserva historial y los totales se recalculan correctamente.

## Fase 07 — PWA y offline limitado (completada)

- [x] Manifest dinámico con nombre, colores e iconos 192/512.
- [x] Service worker con caché solo de recursos estáticos y página offline.
- [x] Indicador online/offline en el panel y en el POS.
- [x] Borradores locales en IndexedDB marcados como NO enviados a cocina.
- [x] Sin sincronización automática: evita duplicados de comandas y cobros.
- [x] Dashboard universal sin datos financieros y accesos rápidos táctiles.
- [x] Notificaciones tipo noty configurables en posición y duración.
- [x] 137 pruebas automatizadas en verde.

Salida: PWA instalable y comportamiento offline comprensible, sin pérdida ni duplicación de pedidos.

## Fase 08 — Reportes y SIFEN (completada)

- [x] Resumen diario con ingresos brutos, devoluciones, ventas netas y últimos pagos.
- [x] Ventas por producto, método de pago y usuario con filtros de fecha.
- [x] Resumen de caja por turno, moneda, fondo, contado y diferencia.
- [x] Exportación CSV e impresión desde navegador.
- [x] Fuentes oficiales DNIT registradas en `docs/SIFEN_SOURCES.md`.
- [x] Adaptador fiscal aislado y deshabilitado (ADR-0007); sin XML, CDC ni emisión.
- [x] 149 pruebas automatizadas en verde.

Salida: reportes conciliados; emisión fiscal solo tras homologación y validación profesional.

## Fase 09 — Pruebas y lanzamiento (software completado)

- [x] Comando `app:preflight` y verificación automática.
- [x] Checklist de producción y plan de rollback (`docs/CHECKLIST_PRODUCCION.md`).
- [x] Matriz de pruebas reales y criterio de cierre del piloto (`docs/PRUEBAS_REALES.md`).
- [x] Manual completo, guía rápida y visor de documentación dentro de la app.
- [x] Pruebas automatizadas: 155 casos, 457 aserciones, 0 fallos.
- [ ] Prueba de operación completa con tablet real.
- [ ] Pruebas con impresoras térmicas reales y papel 58/80 mm.
- [ ] Backups y restauración en servidor real.
- [ ] HTTPS, cron, colas y hardening en dominio real.
- [ ] Piloto en restaurante y aprobación final.

Salida: instalación reproducible en dominio real y personal capacitado. La fase se cierra solo con la evidencia pendiente completada.

## Orden recomendado

00 → 01 → 02 → 03 → 04 → 05 → 06 → 07 → 08 → 09 → 10 → 11 → 12 → 13 → 14 → 15 → 16.

## Fase 10 — Smart Dining: QR (implementada)

- [x] Token seguro por mesa, generación individual y masiva.
- [x] Descarga PNG con logo del restaurante y PDF imprimible con todos los códigos.
- [x] Revocación, regeneración, historial y contador de escaneos.

## Fases 11 a 16 — Leo Smart Dining Experience (11 a 15 implementadas)

- 11: portal público con menú digital, categorías, adicionales e idiomas, reutilizando `products` y `translations`.
- 12: carrito y pedidos digitales con modalidad de confirmación, idempotencia e integración en `orders`/`KitchenService`, sin generar pagos.
- 13: solicitudes de mozo, cuenta y asistencia, con panel del personal y estados de mesa compatibles.
- [x] 14: PWA instalable del cliente, prompt de instalación opcional, personalización y firma "Powered by Leo Systems" configurable.
- [x] 15: analítica digital basada solo en eventos realmente registrados (`digital_events` y `/reports/digital`).
- [x] 16: seguridad, guards móviles y documentación final; pruebas reales siguen en `docs/PRUEBAS_REALES.md`.

No adelantar módulos avanzados si los flujos de mesa, pedido, cocina y cobro aún no son fluidos.
