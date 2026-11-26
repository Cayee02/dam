# Fase 06 — Cancelaciones, devoluciones e inventario básico (completada)

## Objetivo
Corregir pedidos sin borrar operaciones confirmadas, registrar motivos y reembolsos, y ofrecer inventario opcional con historial.

## Tareas
- [x] Cancelación de líneas borrador y enviadas con permisos por rol.
- [x] Motivo, usuario y fecha en cada cancelación.
- [x] Devolución de platos servidos con reembolso ligado al pago original.
- [x] Reembolso nunca superior al pago; estados `partially_refunded` y `refunded`.
- [x] Eventos de pedido (`order_events`) y auditoría general.
- [x] Inventario global opcional con control por producto.
- [x] Descuento de stock al enviar a cocina y reposición al cancelar o devolver.
- [x] Movimientos de stock auditables y panel de inventario.
- [x] KDS marca artículos cancelados.

## Criterios de aceptación
- [x] No se borran líneas confirmadas ni pagos: se cancelan/devuelven con motivo.
- [x] Los reembolsos no superan el importe pagado.
- [x] El saldo del pedido se recalcula tras reembolsos.
- [x] El inventario no bloquea la venta y permite stock negativo registrado.
- [x] 131 pruebas automatizadas, 375 aserciones, 0 fallos.

## Resultado
- Tablas: `order_events`, `refunds`, `stock_movements`; campos de cancelación en `order_items` e `inventory_enabled` en `restaurant_profiles`.
- Enums: `RefundStatus`, `StockDirection`, `OrderEventType`.
- Servicios: `CancellationService`, `RefundService`, `InventoryService`, `OrderEventService`.
- Componente Volt: `inventory.index`.
- Devolución integrada en `cash.checkout`; cancelación integrada en `pos.session`.

## No incluido en esta fase
- PWA, reportes, SIFEN, descuentos comerciales ni ERP de compras.

Siguiente fase: `PHASE_07.md`.
