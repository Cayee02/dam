# Fase 05 — Caja y pagos (completada)

## Objetivo
Permitir cobrar pedidos con uno o varios medios, en distintas monedas, con saldo conciliado y división de cuenta, sin duplicar cobros.

## Tareas
- [x] Apertura y cierre de turno de caja con arqueo por moneda.
- [x] Precuenta imprimible, no fiscal, con reimpresión auditada.
- [x] Pagos mixtos y parciales con métodos configurables.
- [x] Pago en moneda distinta de la base con tasa aplicada e importe base snapshot.
- [x] Vuelto para pagos en efectivo.
- [x] Clave de idempotencia única por operación de pago.
- [x] Bloqueo de fila del pedido para rechazar sobrepagos concurrentes.
- [x] División por ocupante, producto o importe manual.
- [x] Saldo por comensal y asignación opcional de pagos a comensal.
- [x] Comprobante interno de pago imprimible.

## Criterios de aceptación
- [x] Suma de pagos y saldo conciliados.
- [x] No se duplican pagos en reintentos con la misma clave.
- [x] El cierre de caja compara fondo, entradas y contado por moneda.
- [x] 113 pruebas automatizadas, 340 aserciones, 0 fallos.
- [x] ROADMAP.md y CHANGELOG.md actualizados.

## Resultado
- Tablas: `cash_sessions`, `cash_session_currencies`, `payments`, `prechecks`, `order_splits`; `orders.split_mode`; `order_items.assigned_to`.
- Enums: `CashSessionStatus`, `PaymentStatus`, `SplitMode`.
- Servicios: `CashSessionService`, `PaymentService`, `PrecheckService`, `SplitService`.
- Componentes Volt: `cash.index`, `cash.orders`, `cash.checkout`.
- Vistas térmicas: precuenta y comprobante interno.

## No incluido en esta fase
- Devoluciones y reembolsos (Fase 06).
- Facturación SIFEN (Fase 08).
- Reportes automáticos (Fase 08).

Siguiente fase: `PHASE_06.md`.
