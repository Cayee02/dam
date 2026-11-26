# ROADMAP — Leo Restaurant 2.0

## Objetivo

Entregar un sistema web de instalación individual, desplegable en el dominio propio de cada restaurante. La experiencia debe ser táctil, simple y rápida. No construir SaaS ni multi-tenant.

## Fases

- [ ] 01 — Instalación, configuración, usuarios y permisos
- [ ] 02 — Catálogo, idiomas, monedas y métodos de pago
- [ ] 03 — Salones, mesas y POS táctil
- [ ] 04 — Pedidos, comandas y cocina
- [ ] 05 — Caja, precuentas, pagos y división de cuentas
- [ ] 06 — Cancelaciones, devoluciones e inventario básico
- [ ] 07 — PWA y offline limitado
- [ ] 08 — Reportes y módulo fiscal SIFEN
- [ ] 09 — Pruebas reales, instalación y lanzamiento


## Fase 01 — Instalación, configuración y usuarios

- Instalación en dominio/servidor propio.
- Configuración inicial: nombre, logo, colores, moneda base, idioma y datos del restaurante.
- Usuarios y recuperación de contraseña.
- Roles simples: Administrador, Cajero, Mozo, Cocina; Gerente opcional.
- Sidebar administrativo responsive.
- Auditoría de acciones sensibles.

Salida: una instalación nueva puede configurarse y utilizarse sin consola después del despliegue inicial.

## Fase 02 — Catálogo, idiomas y monedas

- Categorías con orden y visibilidad.
- Productos con foto, nombre, descripción, precio y estado.
- Traducciones ES/EN/KO.
- Adicionales y grupos de adicionales.
- Observaciones libres por línea.
- Stock, costo y unidad como campos opcionales.
- PYG, USD y BRL; moneda base y tasas configurables.
- Métodos de pago gestionables desde ajustes.

Salida: alta y edición sencilla desde panel; catálogo visual en POS; cálculos probados.

## Fase 03 — Mesas y POS táctil

- Salones/áreas y mesas configurables.
- Capacidad por mesa y cantidad de ocupantes al abrir.
- Estados visuales: libre, ocupada, cuenta solicitada.
- Abrir, trasladar y unir mesas con confirmación.
- POS táctil de dos paneles.
- Ticket persistente con hora por artículo.
- Búsqueda rápida y categorías visibles.
- Botones grandes y mínimo de pasos.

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

- Cancelar artículo antes/después del envío con permisos.
- Registrar motivo y usuario.
- Devolución de producto/plato y reembolso si corresponde.
- Ajuste de stock según política configurable.
- Historial auditable.
- Inventario sencillo opcional; no construir ERP de compras en esta fase.

Salida: toda corrección conserva historial y los totales se recalculan correctamente.

## Fase 07 — PWA y offline limitado

- Manifest e instalación.
- Iconos y pantalla de inicio.
- Cache de recursos estáticos.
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
- Investigación SIFEN/e-Kuatia con fuentes oficiales.
- Diseño del adaptador fiscal e implementación solo tras validar alcance legal/técnico.

Salida: reportes conciliados; módulo fiscal homologado antes de producción.

## Fase 09 — Pruebas y lanzamiento

- Prueba de operación completa con tablet.
- Pruebas con impresoras reales.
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
