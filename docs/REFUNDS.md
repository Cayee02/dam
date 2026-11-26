# Cancelaciones y devoluciones

- Antes de enviar a cocina, el mozo puede quitar una línea no confirmada según permisos.
- Después de enviar, no borrar: registrar cancelación con motivo y notificar cocina.
- Una devolución de plato/producto debe guardar línea original, cantidad, importe, usuario, fecha y motivo.
- Si corresponde dinero al cliente, registrar reembolso asociado al pago original.
- No devolver más cantidad ni importe del originalmente cobrado.
- Ajustar stock solo si el restaurante utiliza inventario y la política del producto lo permite.
- Las devoluciones sensibles requieren autorización de Administrador/Gerente/Cajero autorizado.
- Todo movimiento debe aparecer en historial y reportes.

## Implementado en Fase 06

- Las líneas borrador y enviadas se cancelan con motivo y usuario; no se borran físicamente.
- Solo Mozo/Admin/Gerente cancelan borradores; las líneas enviadas requieren Admin/Gerente.
- Un pedido con pagos no permite cancelación directa: debe usarse devolución con reembolso.
- El reembolso se vincula al pago original, no supera su saldo disponible y actualiza el estado del pago a `partially_refunded` o `refunded`.
- Cada operación genera un evento en `order_events` y una entrada en auditoría.
- Si el inventario está activo, la cancelación o devolución repone el stock del producto.
