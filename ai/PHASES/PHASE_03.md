# Fase 03 — Mesas y POS táctil (completada)

## Objetivo
Permitir que el mozo abra una mesa, registre ocupantes y cargue productos en un POS táctil con ticket persistente, sin adelantar cocina ni cobros.

## Tareas
- [x] CRUD de salones y mesas con capacidad, orden y disponibilidad.
- [x] Sesiones de mesa con ocupantes, estado y auditoría.
- [x] Apertura de mesa con confirmación si se supera la capacidad.
- [x] Traslado y unión de mesas con transacciones y una sola sesión activa.
- [x] Pedidos y líneas con snapshots de producto, precio, moneda, adicionales y hora.
- [x] POS de dos paneles: ticket a la izquierda y catálogo a la derecha.
- [x] Categorías, búsqueda, tarjetas de producto, adicionales y observaciones rápidas.
- [x] Eliminación de líneas pendientes con confirmación.
- [x] Solicitud/cancelación de cuenta y cierre de mesa sin artículos pendientes.
- [x] Adaptación a tablet vertical y móvil con pestañas.

## Criterios de aceptación
- [x] Un mozo abre mesa, define ocupantes y agrega productos con pocos toques.
- [x] El ticket permanece visible en tablet horizontal y usa pestañas en vertical.
- [x] Cada línea conserva hora, cantidad, Observación, adicionales y estado inicial.
- [x] Agregar más productos no duplica líneas ni comandas previas (aún no hay comandas).
- [x] 79 pruebas automatizadas, 239 aserciones, 0 fallos.

## Resultado
- Tablas: `dining_areas`, `dining_tables`, `table_sessions`, `orders`, `order_items`, `order_item_modifiers`.
- Enums: `DiningTableStatus`, `TableSessionStatus`, `OrderStatus`, `OrderItemStatus`.
- Servicios: `TableSessionService` y `PosOrderService`.
- Componentes Volt: `dining.areas`, `dining.tables`, `pos.tables` y `pos.session`.
- Layout dedicado `layouts/pos.blade.php` y estilos táctiles en `resources/css/app.css`.

## No incluido en esta fase
- Envío a cocina, comandas, KDS, impresión, pagos, devoluciones, PWA ni SIFEN.

Siguiente fase: `PHASE_04.md`.
