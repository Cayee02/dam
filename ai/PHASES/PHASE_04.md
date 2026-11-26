# Fase 04 — Pedidos y cocina (completada)

## Objetivo
Enviar artículos nuevos a cocina de forma incremental, mostrarlos en una pantalla visual y permitir imprimir comandas sin perder el pedido si falla la impresora.

## Tareas
- [x] Envío incremental de líneas `draft` agrupadas por estación.
- [x] Estaciones configurables con nombre traducible, código, papel 58/80 mm e impresión opcional.
- [x] Comandas con numeración consecutiva por pedido y estación.
- [x] Snapshot de adicionales y observación en cada línea de comanda.
- [x] KDS con columnas Pendiente/Preparando/Listo y filtro por estación.
- [x] Transiciones de estado sincronizadas entre comanda y líneas del pedido.
- [x] Vista de impresión térmica desde navegador con botón de impresión.
- [x] Reimpresión marcada como COPIA/REIMPRESIÓN y auditada.
- [x] Confirmación manual de impresión o registro de fallo sin afectar la comanda.
- [x] Notificación visual de comandas nuevas (badge NUEVA y contador).

## Criterios de aceptación
- [x] Agregar un plato nuevo crea una comanda nueva; los anteriores no se reimprimen.
- [x] Un reintento sin artículos nuevos no duplica comandas.
- [x] KDS sigue operativo si la impresora falla.
- [x] 95 pruebas automatizadas, 291 aserciones, 0 fallos.
- [ ] Prueba con impresora térmica real: pendiente de hardware del restaurante (deuda documentada).

## Resultado
- Tablas: `kitchen_stations`, `kitchen_tickets`, `kitchen_ticket_items`; `products.kitchen_station_id`.
- Enums: `KitchenTicketStatus`, `PrintStatus`.
- Servicios: `KitchenService`.
- Componentes Volt: `kitchen.board`, `kitchen.stations`.
- Controlador y vista de impresión: `KitchenTicketPrintController`, `resources/views/kitchen/print.blade.php`.

## Limitaciones
- La impresión usa el diálogo del navegador; no se promete impresión silenciosa.
- El estado "Impresa" se registra solo cuando el usuario confirma visualmente; el servidor no puede verificar la salida física.
- No se implementó bridge local ni impresión de red.

Siguiente fase: `PHASE_05.md`.
