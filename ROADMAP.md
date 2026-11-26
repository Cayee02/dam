# ROADMAP — Leo Restaurant 2.2

## Objetivo

Entregar un sistema web de instalación individual, desplegable en el dominio propio de cada restaurante. La experiencia debe ser táctil, simple y rápida. No construir SaaS ni multi-tenant.

## Estado actual

- Fase 00: completada (definición funcional y decisiones, sin prototipo separado).
- Fase 01: completada (instalación, branding, autenticación, roles, sidebar y auditoría).
- Fase 02: completada (catálogo, traducciones, adicionales, tasas y métodos de pago).
- Fase 03: siguiente fase a implementar.

## Fases

- [x] 00 — Definición funcional y base del proyecto (sin prototipo separado)
- [x] 01 — Instalación, configuración, usuarios y permisos
- [x] 02 — Catálogo, idiomas, monedas y métodos de pago
- [ ] 03 — Salones, mesas y POS táctil
- [ ] 04 — Pedidos, comandas y cocina
- [ ] 05 — Caja, precuentas, pagos y división de cuentas
- [ ] 06 — Cancelaciones, devoluciones e inventario básico
- [ ] 07 — PWA y offline limitado
- [ ] 08 — Reportes y módulo fiscal SIFEN
- [ ] 09 — Pruebas reales, instalación y lanzamiento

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

## Fase 03 — Mesas y POS táctil

- Salones/áreas y mesas configurables.
- Capacidad por mesa y cantidad de ocupantes al abrir.
- Estados visuales libre/ocupada/cuenta solicitada.
- Abrir, trasladar y unir mesas con confirmación.
- POS táctil de dos paneles.
- Ticket persistente con hora por artículo.
- Búsqueda rápida y categorías visibles.
- Botones grandes y mínimo de pasos.
- Validación táctil real en tablet horizontal y vertical.

Salida: mozo abre mesa, define ocupantes y carga productos con fluidez en tablet.

## Fase 04 — Pedidos y cocina

- Guardado de cada línea y hora.
- Envío incremental a cocina.
- Estaciones configurables (cocina, bar, postres).
- KDS simple con columnas Pendiente/Preparando/Listo.
- Impresión de comandas por estación.
- Reimpresión identificada.
- Notificaciones visuales de nuevos pedidos.
- Manejo de error de impresora sin perder pedido.

Salida: al agregar otro plato se imprime/visualiza solo la nueva comanda; pedidos previos no se duplican.

## Fase 05 — Caja y pagos

- Abrir/cerrar turno de caja.
- Precuenta imprimible no fiscal.
- Métodos configurables: efectivo, tarjeta, PIX, transferencia y otros.
- Pagos mixtos y parciales.
- Pago en distintas monedas con tasa registrada.
- División por ocupante, por producto o importe manual.
- Saldo pendiente visible.
- Comprobante interno de pago.

Salida: caja cobra una cuenta con uno o varios medios y concilia el total correctamente.

## Fase 06 — Cancelaciones, devoluciones e inventario básico

- Cancelar líneas antes/después del envío con permisos.
- Registrar motivo y usuario.
- Devolución de producto/plato y reembolso si corresponde.
- Ajuste de stock según política configurable.
- Historial auditable.
- Inventario sencillo opcional; no construir ERP de compras en esta fase.

Salida: toda corrección conserva historial y los totales se recalculan correctamente.

## Fase 07 — PWA y offline limitado

- Manifest e instalación.
- Iconos y pantalla de inicio.
- Caché de recursos estáticos.
- Indicador online/offline.
- Borradores locales opcionales y sincronización controlada.
- Pagos y cierres requieren conexión.
- Guía de instalación en tablets.

Salida: PWA instalable y comportamiento offline comprensible, sin pérdida ni duplicación de pedidos.

## Fase 08 — Reportes y SIFEN

- Dashboard diario sencillo.
- Ventas por fecha, producto, método de pago y usuario.
- Resumen de caja.
- Exportación PDF/Excel si aporta valor.
- Investigación SIFEN/e-Kuatia con fuentes oficiales (`docs/SIFEN_SOURCES.md`).
- Diseño del adaptador fiscal e implementación solo tras validar alcance legal/técnico.

Salida: reportes conciliados; módulo fiscal homologado antes de producción.

## Fase 09 — Pruebas y lanzamiento

- Prueba de operación completa con tablet real.
- Pruebas con impresoras y tamaños de papel reales.
- Pruebas de carga razonables para una instalación.
- Backups y restauración.
- HTTPS, permisos y hardening.
- Manual de instalación y manual rápido de usuario.
- Piloto en restaurante.
- Corrección de fricciones de UX.
- Checklist de producción.

Salida: instalación reproducible en dominio real y personal capacitado.

## Orden recomendado

00 → 01 → 02 → 03 → 04 → 05 → 06 → 07 → 08 → 09.

No adelantar módulos avanzados si los flujos de mesa, pedido, cocina y cobro aún no son fluidos.
