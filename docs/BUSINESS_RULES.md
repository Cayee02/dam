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
15. Toda cancelación, devolución, descuento y cierre registra usuario, fecha y motivo.
16. No confirmar cobro si el servidor no guardó el pago.
17. Un error de impresión nunca elimina ni revierte un pedido.
18. Un borrador offline no es un pedido confirmado.
19. La factura fiscal se emite en el módulo fiscal, separada de la precuenta.
