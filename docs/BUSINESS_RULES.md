# Reglas de negocio

1. Una instalación corresponde a un restaurante; no hay tenants.
2. Una mesa puede tener una sesión activa y una cantidad de ocupantes registrada.
3. Un pedido pertenece a una sesión de mesa o a una modalidad habilitada explícitamente.
4. Cada línea registra producto, descripción, cantidad, precio, moneda, adicionales, observación, usuario y hora.
5. Agregar artículos después de un envío genera una nueva comanda incremental.
6. Una línea enviada no se elimina físicamente; se cancela o devuelve con motivo.
7. Los cambios de precio del catálogo no modifican pedidos existentes.
8. La precuenta es informativa y no fiscal.
9. Un pedido puede recibir varios pagos y métodos.
10. El saldo es total de cuenta menos pagos confirmados más/menos ajustes y reembolsos según reglas contables definidas.
11. La división por ocupante debe permitir asignar artículos o dividir importes manualmente.
12. Los métodos de pago son configurables; PIX puede estar habilitado o no según el país/operación.
13. La moneda base y las tasas se configuran por instalación. Cada operación guarda tasa aplicada.
14. Stock, costo y recetas son opcionales; no bloquear la venta si el restaurante no usa inventario.
15. Toda cancelación, devolución, descuento y cierre registra usuario y fecha. Cancelaciones y devoluciones exigen motivo; el descuento guarda el motivo cuando se informa.
16. No confirmar cobro si el servidor no guardó el pago.
17. Un error de impresión nunca elimina ni revierte un pedido.
18. Un borrador offline no es un pedido confirmado.
19. La factura fiscal se emite en el módulo fiscal, separada de la precuenta.
20. No se admiten propinas. El administrador puede configurar un cargo por servicio (importe fijo o porcentaje) en `/admin/settings`; se aplica siempre que esté activado y se guarda como snapshot en cada pedido al abrirlo, para que un cambio posterior de la configuración no altere cuentas ya abiertas.
21. Se admite un descuento manual por pedido (importe fijo o porcentaje), aplicado por cualquier usuario con permiso de cobro, con motivo opcional y auditado. Orden de cálculo: subtotal → + cargo por servicio (sobre subtotal) → − descuento (sobre subtotal + servicio) → total; el descuento nunca deja el total por debajo de cero.
22. El descuento no puede aplicarse ni quitarse una vez que el pedido tiene algún pago confirmado.
23. Los pagos con tarjeta y PIX se registran de forma manual (sin integración con proveedor) hasta nuevo aviso.
24. Un pago confirmado no se anula después de cerrar la mesa; sólo se admite reembolso mientras la mesa sigue abierta.
25. Las reservas de mesa y las comisiones por mozo no forman parte del alcance actual.
