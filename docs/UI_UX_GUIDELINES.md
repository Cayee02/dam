# Guía UI/UX — simple y táctil

## Objetivo

Que un mozo nuevo pueda abrir una mesa y cargar un pedido con mínima capacitación.

## POS táctil

En tablet horizontal y desktop:
- Izquierda: ticket/pedido actual.
- Derecha: catálogo de productos.
- Encabezado fijo: mesa, ocupantes, mozo y estado.
- Pie del ticket: subtotal/total y acción principal Enviar a cocina.

En tablet vertical:
- Mostrar selector visible Ticket / Productos o paneles apilados.
- No comprimir botones ni texto para forzar dos columnas.

## Catálogo
- Categorías como chips/botones grandes.
- Productos en tarjetas con imagen, nombre y precio.
- Búsqueda simple y visible.
- No abrir detalle si el producto no tiene opciones.
- Si tiene adicionales, mostrar selector directo y compacto.
- Observaciones con opciones rápidas y campo libre.

## Ticket
- Mostrar cada artículo con hora, cantidad, nombre, adicionales y observación.
- Separar visualmente artículos nuevos, enviados y listos.
- Permitir editar borradores antes de enviar.
- Cancelar líneas enviadas requiere permiso y motivo.
- Mostrar total siempre visible.

## Caja
- Mostrar total, pagado y saldo.
- Botones grandes para cada método de pago.
- Permitir agregar varios medios en una misma operación.
- División por ocupante con resumen fácil de entender.

## Cocina
- Tarjetas grandes con mesa, hora, artículos y notas.
- Estados legibles por color y texto; no depender solo del color.
- Ordenar por antigüedad.
- Acción rápida para marcar Preparando/Listo.

## Reglas generales
- Objetivos táctiles mínimo 44–48 px.
- Tipografía legible y contraste AA como objetivo.
- Evitar menús profundos, modales apilados, tablas densas y campos innecesarios.
- Confirmar acciones destructivas.
- Feedback visible para guardado, envío, error de red e impresión.
- Probar con tablet real en orientación horizontal y vertical.

## Vista previa del catálogo (Fase 02)

- Las tarjetas de producto usan foto, categoría, nombre, descripción corta y precio visible.
- Los chips de categoría tienen al menos 48 px de alto y filtran con un toque.
- La grilla se adapta a tablet horizontal, vertical y móvil sin comprimir botones.
- Esta vista es comercial: no permite crear pedidos; esa acción llega con el POS de la Fase 03.
