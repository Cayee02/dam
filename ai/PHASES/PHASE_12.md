# Fase 12 — Carrito y pedidos digitales

## Objetivo
Que el cliente arme su pedido desde el portal y lo envíe al restaurante sin convertirlo en una venta cobrada.

## Estado
**Implementada y probada.** Siguiente: Fase 13 (solicitudes de atención y panel del personal).

## Decisiones
- El carrito vive en la sesión del visitante anónimo (`customer_sessions` + `portal_cart.{token}`).
- Los precios y adicionales se recalculan siempre en servidor desde `products` y `modifier_groups`; el navegador solo envía IDs y cantidades.
- Se reutilizan `PosOrderService::addItem()`, `ProductPricingService` y `KitchenService::send()`; no se duplicó la lógica de precios ni de comandas.
- Para acciones del sistema sin mozo, los actores de auditoría pasaron a ser opcionales (`?User`) en las capas afectadas.
- Idempotencia: hash estable de visitante + carrito + hora; un reintento reutiliza el mismo pedido.

## Implementado
- [x] Carrito con cantidades, adicionales, observaciones, subtotal y revisión antes de enviar.
- [x] Pantalla de estado con polling de 10 s.
- [x] Modalidad **confirmación**: pedido queda `pending_confirmation` con líneas borrador; el personal confirma desde el POS y se envía a cocina.
- [x] Modalidad **directa**: el pedido se confirma y envía a cocina de inmediato.
- [x] `orders.source`, `orders.digital_status` y `orders.digital_reference`.
- [x] Ningún pedido digital crea `Payment`, descuenta saldo de caja ni modifica importes cobrados.
- [x] Botón **Confirmar pedido digital** en el POS cuando corresponde.
- [x] Traducciones ES/EN/KO y pruebas de carrito, idempotencia, confirmación, envío directo y ausencia de pagos.

## Diferido
- Panel general de atención y estados de mesa (Fase 13).
- Configuración editable de la modalidad (Fase 14; hoy se lee desde `smart_dining_settings` con valor por defecto `confirmation`).

## Riesgo controlado
Un pedido digital puede sumar líneas al pedido abierto de la mesa. El cobro sigue siendo exclusivamente una operación del POS con pago válido.
