# Flujo de pedido

## Abrir mesa
- Mozo selecciona salón y mesa libre.
- Registra cantidad de ocupantes.
- Se crea sesión de mesa.

## Agregar productos
- Selecciona categoría y producto.
- Si tiene adicionales, los elige en un panel corto.
- Puede agregar observación rápida o texto.
- La línea aparece inmediatamente en el ticket con hora y usuario.
- El servidor guarda la línea y devuelve confirmación.

## Enviar cocina
- Botón principal Enviar a cocina.
- Se envían solo líneas nuevas/no enviadas.
- Se crea comanda incremental por estación.
- El ticket muestra estado Enviado.

## Agregar más artículos
- Los nuevos productos se agregan al ticket.
- Al enviar nuevamente, solo se genera comanda para los nuevos artículos.

## Cerrar
- Solicitar precuenta.
- Caja registra uno o varios pagos.
- Cuando saldo queda en cero, se cierra pedido y sesión de mesa según permisos.
